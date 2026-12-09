<?php
// La caja «Instalar INDA» explica cómo instalarla en iPhone y en Android (cuando Chrome no avisa solo).
final class InstalarAppTest extends Base
{
    public function testCajaDeInstalarTieneAndroidEIphone(): void
    {
        require_once __DIR__ . '/../public_html/app/vista.php';
        $h = caja_instalar();
        $this->assertStringContainsString('data-android', $h);
        $this->assertStringContainsString('Instalar aplicación', $h);
        $this->assertStringContainsString('data-ios', $h);
    }
}
