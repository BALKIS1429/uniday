<?php

namespace Tests\Feature\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use Tests\TestCase;

class TaskTest extends TestCase
{
    public function test_priority_accepts_only_defined_values(): void
    {
        foreach (TaskPriority::cases() as $priority) {
            $task = new Task;
            $task->priority = $priority->value;

            $this->assertSame($priority, $task->priority);
        }
    }

    public function test_priority_rejects_unknown_values(): void
    {
        $this->expectException(\ValueError::class);

        $task = new Task;
        $task->priority = 'urgent';
    }

    public function test_status_accepts_only_defined_values(): void
    {
        foreach (TaskStatus::cases() as $status) {
            $task = new Task;
            $task->status = $status->value;

            $this->assertSame($status, $task->status);
        }
    }

    public function test_status_rejects_unknown_values(): void
    {
        $this->expectException(\ValueError::class);

        $task = new Task;
        $task->status = 'cancelled';
    }

    public function test_task_belongs_to_its_user_and_optional_subject(): void
    {
        $task = new Task;

        $this->assertSame(User::class, get_class($task->user()->getRelated()));
        $this->assertSame('user_id', $task->user()->getForeignKeyName());
        $this->assertSame(Subject::class, get_class($task->subject()->getRelated()));
        $this->assertSame('subject_id', $task->subject()->getForeignKeyName());
    }
}
