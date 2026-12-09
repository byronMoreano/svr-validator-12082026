<?php

namespace Tests\Unit;

use App\Services\MedicalMediaSanitizationService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MedicalMediaSanitizationServiceTest extends TestCase
{
    #[Test]
    public function it_redacts_structured_identifiers_from_media_text(): void
    {
        $service = new MedicalMediaSanitizationService();

        $input = 'Paciente ID: 1712345678, correo persona@example.com, fecha 24/08/2026.';
        $output = $service->sanitizeFreeText($input);

        $this->assertNotNull($output);
        $this->assertStringNotContainsString('1712345678', $output);
        $this->assertStringNotContainsString('persona@example.com', $output);
        $this->assertStringNotContainsString('24/08/2026', $output);
        $this->assertStringContainsString('[REDACTADO]', $output);
    }

    #[Test]
    public function it_returns_null_for_empty_media_text(): void
    {
        $service = new MedicalMediaSanitizationService();

        $this->assertNull($service->sanitizeFreeText(null));
        $this->assertNull($service->sanitizeFreeText('   '));
    }
}
