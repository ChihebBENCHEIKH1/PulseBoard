<?php

namespace App\Http\Controllers\Api;

use App\Enums\WorkflowState;
use App\Http\Controllers\Controller;
use App\Models\WebhookLog;
use App\Models\Workflow;
use App\Services\WorkflowExecutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function handle(Request $request, int $workflowId, string $token, WorkflowExecutor $executor): JsonResponse
    {
        $workflow = Workflow::where('id', $workflowId)
            ->where('webhook_token', $token)
            ->first();

        if (! $workflow) {
            return response()->json(['error' => 'Invalid webhook URL.'], 404);
        }

        $payload = $request->all();
        $signatureValid = $this->verifySignature($request, $workflow);

        $log = WebhookLog::create([
            'workflow_id' => $workflow->id,
            'method' => $request->method(),
            'ip_address' => $request->ip(),
            'headers' => collect($request->headers->all())->map(fn ($v) => $v[0] ?? null)->toArray(),
            'payload' => $payload,
            'signature_valid' => $signatureValid,
        ]);

        // Only trigger if workflow is active
        if ($workflow->state !== WorkflowState::Active) {
            return response()->json([
                'message' => 'Webhook received but workflow is not active.',
                'webhook_log_id' => $log->id,
            ], 202);
        }

        // Check signature if secret is configured
        $triggerNode = $workflow->getTriggerNode();
        $secret = $triggerNode?->config['secret'] ?? null;

        if ($secret && ! $signatureValid) {
            return response()->json(['error' => 'Invalid signature.'], 401);
        }

        $run = $executor->start($workflow, $payload);

        $log->update([
            'triggered' => true,
            'workflow_run_id' => $run->id,
        ]);

        return response()->json([
            'message' => 'Workflow triggered.',
            'run_id' => $run->id,
            'webhook_log_id' => $log->id,
        ]);
    }

    private function verifySignature(Request $request, Workflow $workflow): ?bool
    {
        $triggerNode = $workflow->getTriggerNode();
        $secret = $triggerNode?->config['secret'] ?? null;

        if (! $secret) {
            return null; // No signature verification configured
        }

        $signature = $request->header('X-Webhook-Signature');

        if (! $signature) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expectedSignature, $signature);
    }
}
