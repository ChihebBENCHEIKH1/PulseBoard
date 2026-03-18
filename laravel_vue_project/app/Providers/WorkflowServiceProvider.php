<?php

namespace App\Providers;

use App\Services\NodeRegistry;
use App\Workflow\Nodes\Actions\DelayAction;
use App\Workflow\Nodes\Actions\HttpRequestAction;
use App\Workflow\Nodes\Actions\SendEmailAction;
use App\Workflow\Nodes\Actions\TransformDataAction;
use App\Workflow\Nodes\Conditions\IfElseCondition;
use App\Workflow\Nodes\Conditions\SwitchCondition;
use App\Workflow\Nodes\Triggers\ManualTrigger;
use App\Workflow\Nodes\Triggers\ScheduleTrigger;
use App\Workflow\Nodes\Triggers\WebhookTrigger;
use Illuminate\Support\ServiceProvider;

class WorkflowServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(NodeRegistry::class, function () {
            $registry = new NodeRegistry();

            // Triggers
            $registry->register(WebhookTrigger::class);
            $registry->register(ScheduleTrigger::class);
            $registry->register(ManualTrigger::class);

            // Actions
            $registry->register(HttpRequestAction::class);
            $registry->register(SendEmailAction::class);
            $registry->register(DelayAction::class);
            $registry->register(TransformDataAction::class);

            // Conditions
            $registry->register(IfElseCondition::class);
            $registry->register(SwitchCondition::class);

            return $registry;
        });
    }
}
