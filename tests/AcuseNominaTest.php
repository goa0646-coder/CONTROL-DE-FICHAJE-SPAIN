<?php

class AcuseNominaTest extends Base
{
    private const JPEG = 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNTAK/9sAQwAQCwwODAoQDg0OEhEQExgoGhgWFhgxIyUdKDozPTw5Mzg3QEhcTkBEV0U3OFBtUVdfYmdoZz5NcXlwZHhcZWdj/9sAQwEREhIYFRgvGhovY0I4QmNjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2Nj/8AAEQgABAAIAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A6DXv+Ke0efUdM/c+Tt/0brC2WC/d/h6k/LtyeuaKKKAP/9k=';

    private function nomina(array $admin, array $u, int $acuse = 1): array
    {
        $archivo = bin2hex(random_bytes(8)) . '.pdf';
        file_put_contents(carpeta_archivos() . "/$archivo", "%PDF-1.4 nomina de prueba");
        consulta($this->db, 'INSERT INTO documentos (usuario_id, titulo, archivo, nombre_original, requiere_firma, acuse, subido_por, subido_utc) VALUES (?, ?, ?, ?, 1, ?, ?, ?)',
            [$u['id'], 'Nómina diciembre', $archivo, 'nomina.pdf', $acuse, $admin['id'], ahora()]);
        return documento($this->db, (int)$this->db->lastInsertId());
    }

    public function testAcuseDeNominaConFirmaDniYCertificado(): void
    {
        $admin = $this->usuario(['rol' => 'admin']);
        $otro = $this->usuario();
        $u = $this->usuario();
        consulta($this->db, "UPDATE usuarios SET dni = '11111111H' WHERE id = ?", [$u['id']]);
        $u = usuario($this->db, (int)$u['id']);
        $d = $this->nomina($admin, $u);
        $this->assertFalse(documento_visible($this->db, $d, $u), 'no se ve hasta firmar');
        $this->assertTrue(documento_visible($this->db, $d, $admin));
        $mal = fn(array $x) => (function () use ($d, $u, $x) { try { acusar_documento($this->db, $d, $u, $x); return 'firmó'; } catch (DomainException) { return 'no'; } })();
        $this->assertSame('no', $mal(['dni' => '11111111H', 'firma' => self::JPEG]), 'sin marcar recibido');
        $this->assertSame('no', $mal(['dni' => '00000000T', 'recibido' => 1, 'firma' => self::JPEG]), 'otro DNI');
        $this->assertSame('no', $mal(['dni' => '11111111H', 'recibido' => 1, 'firma' => 'nada']), 'sin firma');
        $cert = acusar_documento($this->db, $d, $u, ['dni' => '11111111-h', 'recibido' => 1, 'firma' => self::JPEG, 'lat' => '43.3', 'lng' => '-8.4', 'precision' => '20']);
        $this->assertTrue(documento_visible($this->db, $d, $u), 'tras firmar se ve');
        $a = acuse_documento($this->db, (int)$d['id'], (int)$u['id']);
        $this->assertSame([$cert, hash_file('sha256', carpeta_archivos() . '/' . $d['archivo'])], [(int)$a['certificado_id'], $a['hash_archivo']]);
        $c = documento($this->db, $cert);
        $pdf = file_get_contents(carpeta_archivos() . '/' . $c['archivo']);
        $this->assertSame($a['hash_pdf'], hash('sha256', $pdf));
        $this->assertSame(1, substr_count($pdf, '/DCTDecode'));
        $this->assertSame($cert, acusar_documento($this->db, $d, $u, []), 'no se firma dos veces');
        $this->assertFalse(documento_visible($this->db, $d, $otro) && $d['usuario_id'] == $otro['id'], 'ajeno no cuenta');
    }

    public function testNominaAntiguaSigueConSuFirmaYRecordatorio(): void
    {
        $admin = $this->usuario(['rol' => 'admin']);
        $u = $this->usuario();
        $viejo = $this->nomina($admin, $u, 0);
        $this->assertTrue(documento_visible($this->db, $viejo, $u), 'sin acuse no se bloquea');
        $d = $this->nomina($admin, $u);
        $this->assertSame([(int)$u['id']], array_map(fn($p) => (int)$p['id'], acuses_pendientes($this->db, $d)));
        $this->assertSame(1, recordar_acuse($this->db, $d));
        $this->assertSame(0, recordar_acuse($this->db, $d), 'un recordatorio al día');
    }

    public function testLaListaDeMisDocumentosMuestraElAcuse(): void
    {
        $admin = $this->usuario(['rol' => 'admin']);
        $u = $this->usuario();
        $d = $this->nomina($admin, $u);
        $l = documentos_de($this->db, (int)$u['id']);
        $this->assertCount(1, $l);
        $this->assertNull($l[0]['firmado_utc']);
    }
}
