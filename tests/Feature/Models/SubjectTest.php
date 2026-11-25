<?php

namespace Tests\Feature\Models;

use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use Tests\TestCase;

class SubjectTest extends TestCase
{
    public function test_subject_belongs_to_a_user_and_has_many_tasks(): void
    {
        $subject = new Subject;

        $this->assertSame(User::class, get_class($subject->user()->getRelated()));
        $this->assertSame('user_id', $subject->user()->getForeignKeyName());
        $this->assertSame(Task::class, get_class($subject->tasks()->getRelated()));
        $this->assertSame('subject_id', $subject->tasks()->getForeignKeyName());
    }

    public function test_user_has_many_subjects_and_tasks(): void
    {
        $user = new User;

        $this->assertSame(Subject::class, get_class($user->subjects()->getRelated()));
        $this->assertSame('user_id', $user->subjects()->getForeignKeyName());
        $this->assertSame(Task::class, get_class($user->tasks()->getRelated()));
        $this->assertSame('user_id', $user->tasks()->getForeignKeyName());
    }
}
