<?php

namespace App\Tests\Service;

use App\Entity\DocumentType;
use App\Entity\EnrollmentExam;
use App\Entity\EnrollmentSession;
use App\Entity\Exam;
use App\Entity\ScheduledExam;
use App\Entity\Session;
use App\Enum\EnrollmentExamStatusEnum;
use App\Enum\SessionStatusEnum;
use App\Service\DocumentAccessService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * L'attestation de présence exige une présence constatée, pas une simple inscription.
 */
class AttendanceCertificateTest extends TestCase
{
    /** @return iterable<string, array{EnrollmentExamStatusEnum, bool, bool}> */
    public static function pastExamCases(): iterable
    {
        yield 'inscrit, rien de saisi' => [EnrollmentExamStatusEnum::REGISTERED, false, false];
        yield 'épreuve en ligne démarrée' => [EnrollmentExamStatusEnum::REGISTERED, true, true];
        yield 'réussi' => [EnrollmentExamStatusEnum::PASSED, false, true];
        yield 'non réussi' => [EnrollmentExamStatusEnum::FAILED, false, true];
        yield 'absent' => [EnrollmentExamStatusEnum::ABSENT, false, false];
    }

    #[DataProvider('pastExamCases')]
    public function testAfterTheExam(EnrollmentExamStatusEnum $status, bool $started, bool $expected): void
    {
        $this->assertSame($expected, $this->availability(new \DateTime('-1 day'), $status, $started)['available']);
    }

    public function testNotAvailableBeforeTheEndOfTheExam(): void
    {
        $result = $this->availability(new \DateTime('+1 day'), EnrollmentExamStatusEnum::PASSED, false);

        $this->assertFalse($result['available']);
        $this->assertNotNull($result['availableFrom']);
    }

    private function availability(\DateTimeInterface $start, EnrollmentExamStatusEnum $status, bool $started): array
    {
        $exam = new Exam();
        $exam->setDuration(60);

        $session = new Session();
        $session->setStatus(SessionStatusEnum::VALIDATED);

        $scheduledExam = new ScheduledExam();
        $scheduledExam->setExam($exam);
        $scheduledExam->setStartDate($start);
        $session->getScheduledExams()->add($scheduledExam);

        $enrollment = new EnrollmentSession();
        $enrollment->setSession($session);

        $enrollmentExam = new EnrollmentExam();
        $enrollmentExam->setScheduledExam($scheduledExam);
        $enrollmentExam->setStatus($status);
        $enrollmentExam->setStartedAt($started ? $start : null);
        $enrollment->getEnrollmentExams()->add($enrollmentExam);

        $type = new DocumentType();
        $type->setCode(DocumentAccessService::ATTENDANCE_CERTIFICATE);

        return (new DocumentAccessService())->availability($type, $session, $enrollment);
    }
}
