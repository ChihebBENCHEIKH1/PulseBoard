<?php

namespace App\Workflow\Nodes\Actions;

use App\Workflow\Nodes\NodeDefinition;
use Illuminate\Support\Facades\Mail;

class SendEmailAction extends NodeDefinition
{
    public function name(): string { return 'Send Email'; }
    public function type(): string { return 'action'; }
    public function description(): string { return 'Send an email notification.'; }
    public function icon(): string { return 'mail'; }
    public function color(): string { return '#3b82f6'; }

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'to' => ['type' => 'string', 'format' => 'email'],
                'subject' => ['type' => 'string'],
                'body' => ['type' => 'string'],
            ],
            'required' => ['to', 'subject', 'body'],
        ];
    }

    public function execute(array $config, array $input): array
    {
        Mail::raw($config['body'], function ($message) use ($config) {
            $message->to($config['to'])->subject($config['subject']);
        });

        return [
            'sent_to' => $config['to'],
            'subject' => $config['subject'],
            'sent_at' => now()->toISOString(),
        ];
    }
}
