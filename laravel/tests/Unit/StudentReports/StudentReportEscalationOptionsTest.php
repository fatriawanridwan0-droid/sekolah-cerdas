<?php

namespace Tests\Unit\StudentReports;

use App\Services\StudentReports\StudentReportAttachmentService;
use App\Services\StudentReports\StudentReportRoutingService;
use App\Services\StudentReports\StudentReportWorkflowService;
use Mockery;
use PHPUnit\Framework\TestCase;

class StudentReportEscalationOptionsTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_organization_chair_can_escalate_to_advisor_or_homeroom(): void
    {
        $routing = Mockery::mock(StudentReportRoutingService::class);
        $routing->shouldReceive('recipientIds')->twice()->andReturn([11], []);
        $routing->shouldReceive('stageLabel')->twice()->andReturnUsing(fn (string $stage) => $stage);
        $service = new StudentReportWorkflowService($routing, Mockery::mock(StudentReportAttachmentService::class));

        $options = $service->escalationOptions((object) [
            'current_stage' => 'organization_chair',
            'class_id' => 3,
            'organization_id' => 9,
        ]);

        $this->assertSame(['organization_advisor', 'homeroom'], array_column($options, 'stage'));
        $this->assertSame([true, false], array_column($options, 'has_recipients'));
    }

    public function test_class_chair_escalates_to_homeroom_only(): void
    {
        $routing = Mockery::mock(StudentReportRoutingService::class);
        $routing->shouldReceive('recipientIds')->once()->with('homeroom', 3, null)->andReturn([12]);
        $routing->shouldReceive('stageLabel')->once()->with('homeroom')->andReturn('Wali Kelas');
        $service = new StudentReportWorkflowService($routing, Mockery::mock(StudentReportAttachmentService::class));

        $options = $service->escalationOptions((object) [
            'current_stage' => 'class_chair',
            'class_id' => 3,
            'organization_id' => null,
        ]);

        $this->assertSame([[
            'stage' => 'homeroom',
            'label' => 'Wali Kelas',
            'has_recipients' => true,
        ]], $options);
    }
}
