-- Acuse de recibo con firma dibujada, DNI y certificado PDF también para nóminas y documentos nuevos (los antiguos siguen con su firma por contraseña).
ALTER TABLE documentos ADD acuse TINYINT(1) NOT NULL DEFAULT 0;
CREATE TABLE acuses_documento (
  documento_id INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NOT NULL,
  firmado_utc DATETIME NOT NULL,
  dni VARCHAR(255) NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  agente VARCHAR(300) NOT NULL DEFAULT '',
  sesion CHAR(64) NOT NULL DEFAULT '',
  lat DECIMAL(9,6) NULL,
  lng DECIMAL(9,6) NULL,
  precision_m INT UNSIGNED NULL,
  hash_archivo CHAR(64) NOT NULL,
  hash_firma CHAR(64) NOT NULL,
  certificado_id INT UNSIGNED NOT NULL,
  hash_pdf CHAR(64) NOT NULL,
  PRIMARY KEY (documento_id, usuario_id),
  FOREIGN KEY (documento_id) REFERENCES documentos(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  FOREIGN KEY (certificado_id) REFERENCES documentos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
