<?php

class ArreglosGeminiTest extends Base
{
    private function csv(array $fila): string
    {
        $f = fopen('php://memory', 'w+');
        csv_fila($f, $fila);
        rewind($f);
        return stream_get_contents($f);
    }

    public function testCsvNeutralizaFormulas(): void
    {
        $this->assertSame("'=1+1;'@x;'+34;'-cmd;ok;-0:30;-1,5;\"'=a;b\"\n", $this->csv(['=1+1', '@x', '+34', '-cmd', 'ok', '-0:30', '-1,5', '=a;b']));
    }

    public function testErrorDeGeminiNoSeMuestra(): void
    {
        try {
            ia_respuesta(['error' => ['message' => 'API key not valid: AIza...']]);
            $this->fail('debería fallar');
        } catch (DomainException $e) {
            $this->assertStringNotContainsString('AIza', $e->getMessage());
        }
    }

    public function testHtaccessDeAppTieneRespaldoApache22(): void
    {
        $h = file_get_contents(__DIR__ . '/../public_html/app/.htaccess');
        $this->assertStringContainsString('Deny from all', $h);
        $this->assertStringContainsString('Require all denied', $h);
    }
}
