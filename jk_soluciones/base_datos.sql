-- ==============================================================================
-- JK SOLUCIONES E.I.R.L. - BASE DE DATOS MYSQL / MARIADB (XAMPP)
-- Sistema Integral de Ventas, Cotizaciones, Seguimiento, Caja, Facturación y O/S
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS bd_jk_soluciones
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bd_jk_soluciones;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS auditoria;
DROP TABLE IF EXISTS ordenes_servicio;
DROP TABLE IF EXISTS comprobantes_facturacion;
DROP TABLE IF EXISTS caja_chica;
DROP TABLE IF EXISTS pagos;
DROP TABLE IF EXISTS seguimientos;
DROP TABLE IF EXISTS cotizacion_items;
DROP TABLE IF EXISTS cotizaciones;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS configuracion;

SET FOREIGN_KEY_CHECKS = 1;

-- ==============================================================================
-- 1. TABLA: configuracion
-- ==============================================================================
CREATE TABLE configuracion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE DEFAULT 'default',
  business_name VARCHAR(200) NOT NULL,
  ruc VARCHAR(11) NOT NULL,
  address VARCHAR(255) NOT NULL,
  phone VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  website VARCHAR(150) NULL,
  tax_percentage DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  proforma_validity_days INT NOT NULL DEFAULT 15,
  advance_minimum_percentage DECIMAL(5,2) NOT NULL DEFAULT 50.00,
  urgent_alert_hours INT NOT NULL DEFAULT 48,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 2. TABLA: usuarios
-- ==============================================================================
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  username VARCHAR(80) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('ADMINISTRADOR', 'VENDEDOR', 'GERENCIA GENERAL', 'CAJERA') NOT NULL DEFAULT 'VENDEDOR',
  phone VARCHAR(30) NULL,
  status ENUM('Activo', 'Inactivo') NOT NULL DEFAULT 'Activo',
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 3. TABLA: clientes
-- ==============================================================================
CREATE TABLE clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  document_type ENUM('DNI', 'RUC') NOT NULL DEFAULT 'RUC',
  document_number VARCHAR(15) NOT NULL UNIQUE,
  address VARCHAR(255) NOT NULL,
  district VARCHAR(120) NULL,
  latitude DECIMAL(10,6) NULL,
  longitude DECIMAL(10,6) NULL,
  coordinates VARCHAR(80) NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(150) NULL,
  client_type VARCHAR(80) NOT NULL DEFAULT 'Empresa / Jurídica',
  contact_person VARCHAR(150) NULL,
  contact_phone VARCHAR(20) NULL,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 4. TABLA: productos
-- ==============================================================================
CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  category VARCHAR(80) NOT NULL,
  default_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  supplier_reference_price DECIMAL(12,2) NULL,
  supplier_price_history JSON NULL,
  unit VARCHAR(40) NOT NULL DEFAULT 'Unidad',
  description TEXT NOT NULL,
  sku VARCHAR(80) NULL,
  stock INT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  image_url VARCHAR(255) NULL,
  gallery JSON NULL,
  specs JSON NULL,
  brand VARCHAR(80) NULL,
  model VARCHAR(80) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 5. TABLA: cotizaciones
-- ==============================================================================
CREATE TABLE cotizaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  cliente_id INT NULL,
  usuario_id INT NULL,
  client_name VARCHAR(200) NOT NULL,
  client_phone VARCHAR(30) NOT NULL,
  client_address VARCHAR(255) NOT NULL,
  client_document VARCHAR(20) NOT NULL,
  client_type VARCHAR(80) NOT NULL,
  service_address VARCHAR(255) NULL,
  service_district VARCHAR(120) NULL,
  service_latitude DECIMAL(10,6) NULL,
  service_longitude DECIMAL(10,6) NULL,
  service_coordinates VARCHAR(80) NULL,
  description TEXT NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  currency VARCHAR(10) NOT NULL DEFAULT 'PEN',
  conditions JSON NOT NULL,
  status VARCHAR(60) NOT NULL DEFAULT 'Por contactar',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_contact_at DATETIME NULL,
  next_follow_up_at DATETIME NULL,
  closed_at DATETIME NULL,
  is_urgent_48h TINYINT(1) NOT NULL DEFAULT 0,
  notes TEXT NULL,
  total_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  remaining_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  assigned_salesperson VARCHAR(160) NOT NULL,
  previous_status VARCHAR(60) NULL,
  status_changed_at DATETIME NULL,
  status_changed_by VARCHAR(160) NULL,
  status_change_reason TEXT NULL,
  status_history JSON NULL,
  rejection_reason TEXT NULL,
  rejected_at DATETIME NULL,
  rejected_by VARCHAR(160) NULL,
  cancellation_reason TEXT NULL,
  cancelled_at DATETIME NULL,
  cancelled_by VARCHAR(160) NULL,
  accepted_at DATETIME NULL,
  accepted_by VARCHAR(160) NULL,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  locked_reason VARCHAR(255) NULL,
  CONSTRAINT fk_cot_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_cot_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 6. TABLA: cotizacion_items
-- ==============================================================================
CREATE TABLE cotizacion_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cotizacion_id INT NOT NULL,
  producto_id INT NULL,
  product_name VARCHAR(200) NOT NULL,
  sku VARCHAR(80) NULL,
  unit VARCHAR(40) NULL,
  category VARCHAR(80) NOT NULL,
  description TEXT NULL,
  quantity DECIMAL(12,2) NOT NULL DEFAULT 1.00,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT fk_item_cotizacion FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_item_producto FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 7. TABLA: seguimientos
-- ==============================================================================
CREATE TABLE seguimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cotizacion_id INT NOT NULL,
  usuario_id INT NULL,
  date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  user_name VARCHAR(160) NOT NULL,
  type VARCHAR(60) NOT NULL,
  notes TEXT NOT NULL,
  next_follow_up_date DATETIME NULL,
  CONSTRAINT fk_seg_cotizacion FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_seg_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 8. TABLA: pagos
-- ==============================================================================
CREATE TABLE pagos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cotizacion_id INT NOT NULL,
  usuario_id INT NULL,
  date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  percentage_of_total DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  payment_method VARCHAR(80) NOT NULL,
  reference_number VARCHAR(80) NOT NULL,
  registered_by VARCHAR(160) NOT NULL,
  notes TEXT NULL,
  voucher_url LONGTEXT NULL,
  voucher_file_name VARCHAR(255) NULL,
  voucher_file_type VARCHAR(100) NULL,
  voucher_file_size VARCHAR(40) NULL,
  is_locked TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_pago_cotizacion FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_pago_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 9. TABLA: caja_chica
-- ==============================================================================
CREATE TABLE caja_chica (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  usuario_id INT NOT NULL,
  cotizacion_id INT NULL,
  type ENUM('INGRESO', 'EGRESO') NOT NULL,
  category VARCHAR(120) NOT NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  description TEXT NOT NULL,
  date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  registered_by VARCHAR(160) NOT NULL,
  voucher_ref VARCHAR(80) NULL,
  shift ENUM('Mañana', 'Tarde') NOT NULL DEFAULT 'Mañana',
  payment_method VARCHAR(80) NOT NULL DEFAULT 'Efectivo',
  CONSTRAINT fk_caja_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_caja_cotizacion FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 10. TABLA: comprobantes_facturacion
-- ==============================================================================
CREATE TABLE comprobantes_facturacion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  cotizacion_id INT NOT NULL,
  usuario_id INT NULL,
  document_type ENUM('FACTURA', 'BOLETA', 'GUIA_REMISION') NOT NULL,
  type_code VARCHAR(10) NOT NULL,
  series VARCHAR(10) NOT NULL,
  correlative INT NOT NULL,
  document_number VARCHAR(40) NOT NULL UNIQUE,
  emitter_ruc VARCHAR(11) NOT NULL,
  client_document_type VARCHAR(10) NOT NULL,
  client_document VARCHAR(15) NOT NULL,
  client_name VARCHAR(200) NOT NULL,
  client_address VARCHAR(255) NULL,
  currency VARCHAR(10) NOT NULL DEFAULT 'PEN',
  issue_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  accepted_at DATETIME NULL,
  items JSON NOT NULL,
  subtotal DECIMAL(12,2) NULL,
  igv DECIMAL(12,2) NULL,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status VARCHAR(40) NOT NULL DEFAULT 'Borrador',
  registered_by VARCHAR(160) NULL,
  observations TEXT NULL,
  environment VARCHAR(30) NOT NULL DEFAULT 'Beta (Local PHP)',
  sunat_status VARCHAR(40) NULL,
  sunat_code VARCHAR(20) NULL,
  sunat_message TEXT NULL,
  sunat_notes JSON NULL,
  digest_value VARCHAR(120) NULL,
  ticket VARCHAR(80) NULL,
  xml_filename VARCHAR(160) NULL,
  xml_content LONGTEXT NULL,
  is_legacy_mock TINYINT(1) NOT NULL DEFAULT 0,
  transfer_reason VARCHAR(120) NULL,
  transport_mode VARCHAR(80) NULL,
  gross_weight DECIMAL(12,2) NULL,
  origin_address VARCHAR(255) NULL,
  origin_ubigeo VARCHAR(10) NULL,
  destination_ubigeo VARCHAR(10) NULL,
  driver_doc VARCHAR(20) NULL,
  vehicle_plate VARCHAR(20) NULL,
  carrier_ruc VARCHAR(11) NULL,
  carrier_name VARCHAR(160) NULL,
  CONSTRAINT fk_comp_cotizacion FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_comp_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 11. TABLA: ordenes_servicio
-- ==============================================================================
CREATE TABLE ordenes_servicio (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  cotizacion_id INT NOT NULL,
  usuario_id INT NULL,
  client_name VARCHAR(200) NOT NULL,
  client_phone VARCHAR(30) NULL,
  address VARCHAR(255) NOT NULL,
  district VARCHAR(120) NOT NULL,
  coordinates VARCHAR(80) NULL,
  technician_name VARCHAR(160) NOT NULL,
  salesperson_name VARCHAR(160) NOT NULL,
  items_to_install JSON NOT NULL,
  scheduled_date DATE NOT NULL,
  status ENUM('PENDIENTE', 'EN_PROCESO', 'COMPLETADO') NOT NULL DEFAULT 'PENDIENTE',
  technical_report TEXT NULL,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_os_cotizacion FOREIGN KEY (cotizacion_id) REFERENCES cotizaciones(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_os_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- 12. TABLA: auditoria
-- ==============================================================================
CREATE TABLE auditoria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  usuario_id INT NULL,
  timestamp DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  module VARCHAR(60) NOT NULL,
  category VARCHAR(80) NULL,
  status VARCHAR(60) NULL,
  previous_status VARCHAR(60) NULL,
  entity_id VARCHAR(40) NULL,
  user_code VARCHAR(30) NOT NULL,
  user_name VARCHAR(160) NOT NULL,
  user_role VARCHAR(60) NOT NULL,
  action VARCHAR(160) NOT NULL,
  detail TEXT NOT NULL,
  CONSTRAINT fk_aud_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==============================================================================
-- DATOS INICIALES (SEED DATA COMPLETO)
-- ==============================================================================

-- 1. Configuración
INSERT INTO configuracion (
  id, codigo, business_name, ruc, address, phone, email, website,
  tax_percentage, proforma_validity_days, advance_minimum_percentage, urgent_alert_hours
) VALUES (
  1, 'default', 'JK Soluciones y Servicios Asociados E.I.R.L.', '20554891234',
  'Av. Los Próceres 452, Santiago de Surco, Lima - Perú', '(01) 489-1234 / 987-654-321',
  'contacto@jksoluciones.pe', 'https://jksoluciones.pe', 18.00, 15, 50.00, 48
);

-- 2. Usuarios (contraseñas reales hasheadas con bcrypt $2y$12$)
-- Credenciales demo:
--   maria.gerencia   / 123400
--   maria.admin      / 567800
--   evert.admin      / 901200
--   anthony.vendedor / 345600
--   cajera.demo      / 432100
INSERT INTO usuarios (id, codigo, name, email, username, password_hash, role, phone, status, created_at) VALUES
  (1, 'USR-001', 'María Elena Pardo Uribe', 'gerencia@jksoluciones.pe', 'maria.gerencia', '$2y$12$R5Bgot3AebuBxZRy91gxvuO5.sOlPLzzhH1XiLlIArQ54jT1LZo4a', 'GERENCIA GENERAL', '951234876', 'Activo', DATE_SUB(NOW(), INTERVAL 30 DAY)),
  (2, 'USR-002', 'María Elena Pardo Uribe', 'administracion@jksoluciones.pe', 'maria.admin', '$2y$12$LfTHLfSZZHIFZIb5Uw0Q6ePkZgFuVko9ryjGi0q.PdHNUdmpkVGLi', 'ADMINISTRADOR', '951234876', 'Activo', DATE_SUB(NOW(), INTERVAL 30 DAY)),
  (3, 'USR-003', 'Evert Omar Palacios Morales', 'evert.palacios@jksoluciones.pe', 'evert.admin', '$2y$12$ult4eNXRxqfL2d28W2.aWOjyU0yNZojYBTyW8Y8tv07QZtYxAfIWi', 'ADMINISTRADOR', '994123876', 'Activo', DATE_SUB(NOW(), INTERVAL 30 DAY)),
  (4, 'USR-004', 'Anthony Espinoza Pardo', 'ventas@jksoluciones.pe', 'anthony.vendedor', '$2y$12$mGq6IZlfkaWvZdqlSyeGueO8Md1nZUXI8pYiIjjFXu5eQf4Sw3mwG', 'VENDEDOR', '987654321', 'Activo', DATE_SUB(NOW(), INTERVAL 30 DAY)),
  (5, 'USR-005', 'Rosa María Martínez Cruz', 'caja@jksoluciones.pe', 'cajera.demo', '$2y$12$h7atMreSkmoZ.8KNpQtQS.aVjLUIbxH4RrZ/2RK9n2YIPUa0XghGy', 'CAJERA', '978123456', 'Activo', DATE_SUB(NOW(), INTERVAL 30 DAY));

-- 3. Clientes (CLI-001 a CLI-006)
INSERT INTO clientes (
  id, codigo, name, document_type, document_number, address, district,
  latitude, longitude, coordinates, phone, email, client_type, contact_person, contact_phone, is_locked, created_at
) VALUES
  (1, 'CLI-001', 'Cliente Demo - Bodega & Minimarket San José', 'RUC', '20554891234', 'Av. Los Próceres 452, Santiago de Surco, Lima', 'Santiago de Surco, Lima', -12.112400, -76.989200, '-12.112400, -76.989200', '987654321', 'contacto@minimarketsanjose.pe', 'Empresa / Jurídica', 'Sr. Roberto Méndez (Administrador)', '987654321', 0, '2026-08-20 10:00:00'),
  (2, 'CLI-002', 'Inversiones y Logística del Pacífico S.A.C.', 'RUC', '20601897452', 'Calle Las Begonias 320, Of. 501, San Isidro, Lima', 'San Isidro, Lima', -12.093100, -77.025600, '-12.093100, -77.025600', '994123876', 'logistica@inversionespacifico.com', 'Empresa / Jurídica', 'Ing. Carlos Valdivia (Gerente de Operaciones)', '994112233', 0, '2026-08-18 14:30:00'),
  (3, 'CLI-003', 'Sra. Patricia Benavides (Residencial)', 'DNI', '44521098', 'Jr. Monte Umbroso 184, La Molina, Lima', 'La Molina, Lima', -12.083300, -76.938900, '-12.083300, -76.938900', '951234876', 'patricia.benavides@gmail.com', 'Persona Natural', 'Patricia Benavides', NULL, 0, '2026-08-15 09:15:00'),
  (4, 'CLI-004', 'Condominio Torres de San Borja', 'RUC', '20498761230', 'Av. Aviación 2890, San Borja, Lima', 'San Borja, Lima', -12.091500, -77.001200, '-12.091500, -77.001200', '981290345', 'junta.directiva@torressanborja.pe', 'Institución / Condominio', 'Lic. Fernando Gutiérrez (Presidente Junta)', '981290345', 0, '2026-08-10 11:00:00'),
  (5, 'CLI-005', 'Consultorios Médicos Especializados Miraflores', 'RUC', '20512398411', 'Av. Larco 743, Miraflores, Lima', 'Miraflores, Lima', -12.122800, -77.029800, '-12.122800, -77.029800', '976541239', 'admin@consultoriosmiraflores.pe', 'Empresa / Jurídica', 'Dra. Gabriela Soto (Directora Médica)', '976554433', 0, '2026-08-22 16:00:00'),
  (6, 'CLI-006', 'Dr. Alejandro Morales Ramos', 'DNI', '10784512', 'Calle Schell 150, Dpto 402, Miraflores, Lima', 'Miraflores, Lima', -12.122500, -77.029000, '-12.122500, -77.029000', '965874123', 'alejandro.morales@saludplus.pe', 'Persona Natural', 'Alejandro Morales', NULL, 0, '2026-08-23 08:45:00');

-- 4. Productos del Catálogo (PROD-001 a PROD-030)
INSERT INTO productos (
  id, codigo, name, category, default_price, supplier_reference_price, supplier_price_history,
  unit, description, sku, stock, active, image_url, gallery, specs, brand, model
) VALUES
  (1, 'PROD-001', 'Kit de cámaras de seguridad CCTV HD (4 Canales)', 'CCTV', 900.00, NULL, '[]', 'Kit', 'Incluye DVR 4 canales, 4 cámaras HD 1080p, Disco 1TB Western Digital Purple, fuente y conectores.', 'DS-KIT-HD4', 15, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg","assets/images/hikvision_nvr_poe_1792896087859.jpg"]', '["4 Cámaras Bullet 1080p visión nocturna IR 20m","1 DVR 4 Canales Pentahíbrido H.265+","1 Disco Duro 1TB WD Purple para videovigilancia 24/7","Fuente de poder 12V 5A y 4 pares balun HD"]', 'Hikvision', 'DS-KIT-HD4'),
  (2, 'PROD-002', 'Kit de cámaras de seguridad CCTV IP PoE (8 Canales)', 'CCTV', 2450.00, NULL, '[]', 'Kit', 'NVR 8 canales 4K, 8 cámaras IP bullet/domo con visión nocturna a color, Switch PoE y Disco 2TB.', 'DH-NVR-POE8', 8, 1, 'assets/images/dahua_poe_cctv_kit_1792896608379.jpg', '["assets/images/dahua_poe_cctv_kit_1792896608379.jpg","assets/images/hikvision_nvr_poe_1792896087859.jpg"]', '["8 Cámaras IP PoE 4MP con audio incorporado","1 NVR 8 Canales 4K Ultra HD con compresión H.265","1 Disco Duro 2TB Seagate SkyHawk para CCTV","Protección climática IP67 para intemperie"]', 'Dahua Technology', 'DH-NVR-POE8'),
  (3, 'PROD-003', 'Cámara IP Domo Antivandálica 4MP con Micrófono', 'CCTV', 280.00, NULL, '[]', 'Unidad', 'Lente 2.8mm, audio bidireccional, detección humana por IA, protección IP67 e IK10.', 'DS-2CD1143G0-I', 24, 1, 'assets/images/hikvision_dome_camera_1792896040628.jpg', '["assets/images/hikvision_dome_camera_1792896040628.jpg","assets/images/hikvision_dome_angle_1792896623790.jpg"]', '["Sensor CMOS 1/3\\\" 4 Megapíxeles (2560 × 1440)","Cúpula con certificación antivandálica IK10","Micrófono omnidireccional integrado","Lente gran angular 2.8mm (campo visual 98°)"]', 'Hikvision', 'DS-2CD1143G0-I'),
  (4, 'PROD-004', 'Sistema de Alarma Inalámbrica Inteligente con discador', 'Alarmas', 1200.00, NULL, '[]', 'Sistema', 'Central inteligente, 3 sensores de movimiento PIR antimascotas, 2 magnéticos y sirena exterior 110dB.', 'HUB-2-PLUS', 12, 1, 'assets/images/wireless_alarm_kit_1792896111434.jpg', '["assets/images/wireless_alarm_kit_1792896111434.jpg"]', '["Central híbrida GSM 4G + WiFi y batería de respaldo 16h","3 Detectores de movimiento PIR con discriminación animal","2 Sensores magnéticos para puertas/ventanas","Sirena exterior estroboscópica 110dB"]', 'Ajax / DSC', 'HUB-2-PLUS'),
  (5, 'PROD-005', 'Control de Acceso Biométrico y Tarjeta RFID con software', 'Control de Acceso', 850.00, NULL, '[]', 'Unidad', 'Lector biométrico de huella dactilar, teclado touch, reporte de asistencias por TCP/IP.', 'K40-PRO', 10, 1, 'assets/images/zkteco_biometric_1792896098963.jpg', '["assets/images/zkteco_biometric_1792896098963.jpg"]', '["Lector biométrico de huella dactilar SilkID","Lector de tarjetas de proximidad RFID 125kHz","Capacidad: 3,000 huellas y 100,000 marcaciones","Conexión TCP/IP y puerto USB para descarga"]', 'ZKTeco', 'K40-PRO'),
  (6, 'PROD-006', 'Videoportero IP con Pantalla Táctil 7" y App Móvil', 'Control de Acceso', 980.00, NULL, '[]', 'Kit', 'Frente de calle metálico con cámara HD, pantalla color para interior y apertura remota desde smartphone.', 'DS-KIS603-P', 6, 1, 'assets/images/hikvision_intercom_1792896075794.jpg', '["assets/images/hikvision_intercom_1792896075794.jpg"]', '["Frente de calle metálico antivandálico con cámara 2MP HD","Pantalla táctil IPS de 7 pulgadas a color para interior","Apertura de cerradura eléctrica y enlace a smartphone","Conexión PoE y soporte para tarjetas de acceso"]', 'Hikvision', 'DS-KIS603-P'),
  (7, 'PROD-007', 'Punto de Red Cat6 estructurado con canalización', 'Redes y Cableado', 95.00, NULL, '[]', 'Punto', 'Tendido con cable 100% cobre Dixon/Furukawa, canaleta Dexson, jack RJ45 y patch cord certificado.', 'CAT6-UTP-100', 150, 1, 'assets/images/cat6_cable_box_1792896122431.jpg', '["assets/images/cat6_cable_box_1792896122431.jpg"]', '["Cable UTP Categoría 6 100% cobre certificado 250MHz","Canaleta decorativa Dexson con cinta adhesiva y taquetes","Jack RJ45 hembra Cat6 y Faceplate blanco de 1 vía","Patch Cord certificado de 1 metro y certificación"]', 'Dixon / Panduit', 'CAT6-UTP-100'),
  (8, 'PROD-008', 'Servicio de Instalación, Configuración y Puesta en Marcha', 'Servicios', 350.00, NULL, '[]', 'Servicio', 'Mano de obra técnica calificada, configuración en smartphones/computadoras y capacitación de uso.', 'SRV-INST-PRO', 99, 1, 'assets/images/installation_service_1792896134593.jpg', '["assets/images/installation_service_1792896134593.jpg"]', '["Técnicos calificados con implementos SCTR y EPP","Tendido prolijo y etiquetado normativo","Apertura P2P y configuración en dispositivos móviles","Prueba de cobertura y acta de conformidad"]', 'JK Soluciones', 'SRV-INST-PRO'),
  (9, 'PROD-009', 'Grabador NVR 16 Canales 4K Ultra HD', 'CCTV', 1150.00, NULL, '[]', 'Unidad', 'Grabador IP NVR 16 canales 4K con soporte para 2 discos SATA de hasta 10TB y compresión H.265+.', 'DS-7616NI-Q2', 5, 1, 'assets/images/hikvision_nvr_16ch_1792896573774.jpg', '["assets/images/hikvision_nvr_16ch_1792896573774.jpg"]', '["Ancho de banda entrante 160 Mbps","Salida HDMI 4K independiente","Compatibilidad ONVIF Profile S/G/T","Acceso remoto con app Hik-Connect"]', 'Hikvision', 'DS-7616NI-Q2'),
  (10, 'PROD-010', 'Sensor de Movimiento PIR Infrarrojo Antimascotas', 'Alarmas', 145.00, NULL, '[]', 'Unidad', 'Detector volumétrico con inmunidad animal hasta 25 kg y cobertura de 12x12 metros a 90°.', 'LC-100-PI', 35, 1, 'assets/images/pir_motion_sensor_1792896585926.jpg', '["assets/images/pir_motion_sensor_1792896585926.jpg"]', '["Sensor piroeléctrico Quad de alta precisión","Inmunidad a mascotas de hasta 25 kg","Compensación digital de temperatura","Tamper antisabotaje"]', 'DSC', 'LC-100-PI'),
  (11, 'PROD-011', 'Switch Gigabit PoE+ 8 Puertos + 2 Uplink', 'Redes y Cableado', 420.00, NULL, '[]', 'Unidad', 'Switch para CCTV IP con 8 puertos Gigabit PoE+ 802.3at (120W total) y 2 puertos Uplink.', 'TL-SG1008P', 14, 1, 'assets/images/poe_gigabit_switch_1792896597018.jpg', '["assets/images/poe_gigabit_switch_1792896597018.jpg"]', '["8 Puertos RJ45 Gigabit con soporte PoE+ 802.3af/at","Potencia PoE total de 120W","Modo extendido hasta 250m para cámaras","Carcasa metálica robusta para montaje"]', 'TP-Link', 'TL-SG1008P'),
  (12, 'PROD-012', 'KIT ALARMA AX PRO 48 ZONAS', 'Alarmas', 392.00, 392.00, '[]', 'Kit', 'Kit alarma inalámbrica AX Pro de 48 zonas Hikvision.', 'HK-DS-PWA48-KIT-WB', NULL, 1, 'assets/images/wireless_alarm_kit_1792896111434.jpg', '["assets/images/wireless_alarm_kit_1792896111434.jpg"]', '[]', 'Hikvision', NULL),
  (13, 'PROD-013', 'AX PRO KIT ALARMA 3G/4G 48 ZONAS. INCLUYE PANEL, PIR, MAGN Y PULSADOR', 'Alarmas', 600.00, 600.00, '[]', 'Kit', 'Kit alarma AX Pro 3G/4G de 48 zonas Hikvision. Incluye panel, PIR, magnético y pulsador.', 'HK-DS-PWA48-KIT-WB(LA)', NULL, 1, 'assets/images/wireless_alarm_kit_1792896111434.jpg', '["assets/images/wireless_alarm_kit_1792896111434.jpg"]', '[]', 'Hikvision', NULL),
  (14, 'PROD-014', 'DVR 8CH ACUSENSE 3K/5MP CON AUDIO', 'CCTV', 345.00, 345.00, '[]', 'Unidad', 'Grabador DVR de 8 canales AcuSense 3K/5MP con audio Hikvision.', 'IDS7208HQHI-M1/XT', NULL, 1, 'assets/images/hikvision_nvr_poe_1792896087859.jpg', '["assets/images/hikvision_nvr_poe_1792896087859.jpg"]', '[]', 'Hikvision', NULL),
  (15, 'PROD-015', 'CÁMARA CCTV DOMO CON AUDIO 2MP FULL HD', 'CCTV', 73.00, 73.00, '[{"quotationRef":"S44465","unitPrice":70},{"quotationRef":"S45070","unitPrice":72},{"quotationRef":"S46676 y S47822","unitPrice":73}]', 'Unidad', 'Cámara CCTV tipo domo con audio 2MP Full HD Hikvision.', 'DS-2CE76D0T-LPFS', NULL, 1, 'assets/images/hikvision_dome_camera_1792896040628.jpg', '["assets/images/hikvision_dome_camera_1792896040628.jpg"]', '[]', 'Hikvision', NULL),
  (16, 'PROD-016', 'VIDEO BALUN A PRESIÓN GENÉRICO', 'CCTV', 5.00, 5.00, '[]', 'Unidad', 'Video balun a presión genérico para transmisión de video CCTV.', 'VBP', NULL, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg"]', '[]', 'Genérico', NULL),
  (17, 'PROD-017', 'CONECTOR DC (PAR)', 'CCTV', 2.00, 2.00, '[]', 'Unidad', 'Par de conectores DC de alimentación para instalaciones CCTV.', 'DCPAR', NULL, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg"]', '[]', NULL, NULL),
  (18, 'PROD-018', 'CABLE PULPO DE 1x4 PARA FUENTE CCTV', 'CCTV', 5.00, 5.00, '[]', 'Unidad', 'Cable divisor pulpo de 1x4 salidas para fuente de alimentación CCTV.', 'PUL4CCTV', NULL, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg"]', '[]', NULL, NULL),
  (19, 'PROD-019', 'FUENTE 12V 5A DC', 'CCTV', 25.00, 25.00, '[]', 'Unidad', 'Fuente de alimentación regulada de 12V 5A DC para equipos CCTV.', '12V5ACHI', NULL, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg"]', '[]', NULL, NULL),
  (20, 'PROD-020', 'CAJA PASE PVC CON BISAGRA 10CM x10CM', 'CCTV', 3.00, 3.00, '[]', 'Unidad', 'Caja de pase PVC con bisagra de 10cm x 10cm para protección de empalmes CCTV.', 'CAJABIS', NULL, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg"]', '[]', NULL, NULL),
  (21, 'PROD-021', 'DVR 16CH ACUSENSE FULL HD CON AUDIO', 'CCTV', 630.00, 630.00, '[]', 'Unidad', 'Grabador DVR de 16 canales AcuSense Full HD con audio Hikvision.', 'IDS-7216HQHI-M1/XT', NULL, 1, 'assets/images/hikvision_nvr_16ch_1792896573774.jpg', '["assets/images/hikvision_nvr_16ch_1792896573774.jpg"]', '[]', 'Hikvision', NULL),
  (22, 'PROD-022', 'KIT CONEXION CCTV BALUN, DC, FUENTE 12V 1AMP', 'CCTV', 15.00, 15.00, '[]', 'Kit', 'Kit de conexión para cámara CCTV: video balun, conector DC y fuente 12V 1AMP.', 'KITCCTV1A', NULL, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg"]', '[]', NULL, NULL),
  (23, 'PROD-023', 'CAJA PASE PVC 10CM x10CM', 'CCTV', 3.00, 3.00, '[]', 'Unidad', 'Caja de pase PVC de 10cm x 10cm para accesorios y conexiones CCTV.', 'CP10T', NULL, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg"]', '[]', NULL, NULL),
  (24, 'PROD-024', 'SUPRESOR DE PICO 6 TOMAS', 'CCTV', 15.00, 15.00, '[]', 'Unidad', 'Supresor de pico eléctrico de 6 tomas para protección de equipos.', '492723BK', NULL, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg"]', '[]', NULL, NULL),
  (25, 'PROD-025', 'TURBO 8.0 TURRET PT 3K AUDIO 2 VIAS & SIRENA IR25M 2.8MM', 'CCTV', 155.00, 155.00, '[]', 'Unidad', 'Cámara Hikvision Turbo 8.0 Turret PT 3K con audio de 2 vías, sirena, IR 25m y lente 2.8mm.', 'DS-2CE70K0T-PTLXTS', NULL, 1, 'assets/images/hikvision_dome_camera_1792896040628.jpg', '["assets/images/hikvision_dome_camera_1792896040628.jpg"]', '[]', 'Hikvision', NULL),
  (26, 'PROD-026', 'KIT CONEXION CCTV BALUN, DC, FUENTE 12V 2AMP', 'CCTV', 17.00, 17.00, '[]', 'Kit', 'Kit de conexión para cámara CCTV: video balun, conector DC y fuente 12V 2AMP.', 'KITCCTV2A', NULL, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg"]', '[]', NULL, NULL),
  (27, 'PROD-027', 'REGLETA NEGRA 6 TOMAS', 'CCTV', 15.00, 15.00, '[]', 'Unidad', 'Regleta eléctrica Forza de color negro con 6 tomas.', 'FPS-001B', NULL, 1, 'assets/images/hikvision_cctv_kit_1792896054355.jpg', '["assets/images/hikvision_cctv_kit_1792896054355.jpg"]', '[]', 'Forza', NULL),
  (28, 'PROD-028', 'DOMO 2MP SMART HYBRID LIGHT IR 40M 2.8MM AUDIO 2 VIAS', 'CCTV', 97.00, 97.00, '[]', 'Unidad', 'Cámara domo Hikvision 2MP Smart Hybrid Light con IR 40m, lente 2.8mm y audio de 2 vías.', 'DS-2CE78D0T-LTS', NULL, 1, 'assets/images/hikvision_dome_camera_1792896040628.jpg', '["assets/images/hikvision_dome_camera_1792896040628.jpg"]', '[]', 'Hikvision', NULL),
  (29, 'PROD-029', 'CABLE UTP CAT 5E PURO COBRE LSZH DIXON', 'Redes y Cableado', 1.30, 1.30, '[]', 'Metro', 'Cable UTP Categoría 5E 100% puro cobre con cubierta LSZH marca Dixon por metro.', '7060/25 LSZH', NULL, 1, 'assets/images/cat6_cable_box_1792896122431.jpg', '["assets/images/cat6_cable_box_1792896122431.jpg"]', '[]', 'Dixon', NULL),
  (30, 'PROD-030', 'CABLE UTP CAT 5E PURO COBRE POR METRO HIKVISION', 'Redes y Cableado', 1.30, 1.30, '[]', 'Metro', 'Cable UTP Categoría 5E 100% puro cobre por metro marca Hikvision.', 'DS-1LN5E-E/E (MT)', NULL, 1, 'assets/images/cat6_cable_box_1792896122431.jpg', '["assets/images/cat6_cable_box_1792896122431.jpg"]', '[]', 'Hikvision', NULL);

-- 5. Cotizaciones (COT-001 a COT-012)
INSERT INTO cotizaciones (
  id, codigo, cliente_id, usuario_id, client_name, client_phone, client_address, client_document, client_type,
  service_address, service_district, service_latitude, service_longitude, service_coordinates,
  description, subtotal, tax_amount, total_amount, currency, conditions, status,
  created_at, last_updated_at, last_contact_at, next_follow_up_at, closed_at, is_urgent_48h,
  notes, total_paid, remaining_balance, assigned_salesperson,
  previous_status, status_changed_at, status_changed_by, status_change_reason, status_history,
  rejection_reason, rejected_at, rejected_by, cancellation_reason, cancelled_at, cancelled_by,
  is_locked, locked_reason
) VALUES
  (1, 'COT-001', 1, 4, 'Cliente Demo - Bodega & Minimarket San José', '987654321', 'Av. Los Próceres 452, Santiago de Surco, Lima', '20554891234', 'Empresa / Jurídica',
   'Av. Los Próceres 452, Santiago de Surco, Lima', 'Santiago de Surco, Lima', -12.112400, -76.989200, '-12.112400, -76.989200',
   'Instalación de sistema de videovigilancia CCTV para interior de tienda y zona de caja registradora.', 1800.00, 0.00, 1800.00, 'PEN',
   '{"validityDays":15,"deliveryTime":"48 a 72 horas luego de confirmar adelanto","warrantyMonths":12,"paymentTerms":"50% de adelanto al aprobar y 50% contra entrega e instalación"}',
   'En seguimiento', DATE_SUB(NOW(), INTERVAL 52 HOUR), DATE_SUB(NOW(), INTERVAL 50 HOUR), DATE_SUB(NOW(), INTERVAL 50 HOUR), DATE_SUB(NOW(), INTERVAL 14 HOUR), NULL, 1,
   'COT-001 – Cliente solicita revisar cantidad de cámaras y ángulo hacia almacén.', 0.00, 1800.00, 'Anthony Espinoza Pardo (USR-004)',
   NULL, NULL, NULL, NULL, '[]', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL),

  (2, 'COT-002', 2, 4, 'Inversiones y Logística del Pacífico S.A.C.', '994123876', 'Calle Las Begonias 320, Of. 501, San Isidro, Lima', '20601897452', 'Empresa / Jurídica',
   'Calle Las Begonias 320, Of. 501, San Isidro, Lima', 'San Isidro, Lima', -12.093100, -77.025600, '-12.093100, -77.025600',
   'Implementación de control de acceso biométrico para almacén central y oficinas de gerencia.', 3000.00, 0.00, 3000.00, 'PEN',
   '{"validityDays":15,"deliveryTime":"3 a 5 días hábiles","warrantyMonths":24,"paymentTerms":"60% adelanto al aceptar y 40% al finalizar"}',
   'Por contactar', DATE_SUB(NOW(), INTERVAL 74 HOUR), DATE_SUB(NOW(), INTERVAL 74 HOUR), NULL, NULL, NULL, 1,
   'Cotización generada por solicitud web. Cliente pendiente de primer contacto comercial.', 0.00, 3000.00, 'Anthony Espinoza Pardo (USR-004)',
   NULL, NULL, NULL, NULL, '[]', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL),

  (3, 'COT-003', 3, 4, 'Sra. Patricia Benavides (Residencial)', '951234876', 'Jr. Monte Umbroso 184, La Molina, Lima', '44521098', 'Persona Natural',
   'Jr. Monte Umbroso 184, La Molina, Lima', 'La Molina, Lima', -12.083300, -76.938900, '-12.083300, -76.938900',
   'Sistema de alarma inalámbrica para vivienda unifamiliar de 2 pisos con monitoreo en app.', 1480.00, 0.00, 1480.00, 'PEN',
   '{"validityDays":10,"deliveryTime":"24 a 48 horas","warrantyMonths":12,"paymentTerms":"50% adelanto y 50% al terminar instalación"}',
   'En seguimiento', DATE_SUB(NOW(), INTERVAL 26 HOUR), DATE_SUB(NOW(), INTERVAL 8 HOUR), DATE_SUB(NOW(), INTERVAL 8 HOUR), DATE_ADD(NOW(), INTERVAL 3 HOUR), NULL, 0,
   'Cliente consultó sobre si la alarma funciona ante cortes de energía (confirmado respaldo de batería 24h).', 0.00, 1480.00, 'Anthony Espinoza Pardo (USR-004)',
   NULL, NULL, NULL, NULL, '[]', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL),

  (4, 'COT-004', 4, 4, 'Condominio Torres de San Borja', '981290345', 'Av. Aviación 2890, San Borja, Lima', '20498761230', 'Institución / Condominio',
   'Av. Aviación 2890, San Borja, Lima', 'San Borja, Lima', -12.091500, -77.001200, '-12.091500, -77.001200',
   'Renovación integral del sistema CCTV IP para 3 torres, áreas comunes y accesos vehiculares.', 6800.00, 0.00, 6800.00, 'PEN',
   '{"validityDays":20,"deliveryTime":"5 a 7 días hábiles","warrantyMonths":18,"paymentTerms":"50% adelanto para insumos y 50% al acta de conformidad"}',
   'Por contactar', DATE_SUB(NOW(), INTERVAL 80 HOUR), DATE_SUB(NOW(), INTERVAL 80 HOUR), NULL, NULL, NULL, 1,
   'Solicitud de renovación CCTV ingresada. Asesor pendiente de realizar primer contacto para coordinar visita.', 0.00, 6800.00, 'Anthony Espinoza Pardo (USR-004)',
   NULL, NULL, NULL, NULL, '[]', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL),

  (5, 'COT-005', 5, 4, 'Consultorios Médicos Especializados Miraflores', '976541239', 'Av. Larco 743, Miraflores, Lima', '20512398411', 'Empresa / Jurídica',
   'Av. Larco 743, Miraflores, Lima', 'Miraflores, Lima', -12.122800, -77.029800, '-12.122800, -77.029800',
   'Videoportero IP con intercomunicación hacia 6 consultorios y control de chapa eléctrica.', 2300.00, 0.00, 2300.00, 'PEN',
   '{"validityDays":15,"deliveryTime":"48 horas","warrantyMonths":12,"paymentTerms":"50% adelanto y 50% al término"}',
   'En seguimiento', DATE_SUB(NOW(), INTERVAL 14 HOUR), DATE_SUB(NOW(), INTERVAL 14 HOUR), DATE_SUB(NOW(), INTERVAL 14 HOUR), DATE_ADD(NOW(), INTERVAL 26 HOUR), NULL, 0,
   'Administración médica coordinando fecha tentativa de visita técnica.', 0.00, 2300.00, 'Anthony Espinoza Pardo (USR-004)',
   NULL, NULL, NULL, NULL, '[]', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL),

  (6, 'COT-006', 6, 4, 'Dr. Alejandro Morales Ramos', '965874123', 'Calle Schell 150, Dpto 402, Miraflores, Lima', '10784512', 'Persona Natural',
   'Calle Schell 150, Dpto 402, Miraflores, Lima', 'Miraflores, Lima', -12.122500, -77.029000, '-12.122500, -77.029000',
   'Instalación de Kit CCTV HD para departamento y cochera subterránea.', 1200.00, 0.00, 1200.00, 'PEN',
   '{"validityDays":15,"deliveryTime":"24 horas","warrantyMonths":12,"paymentTerms":"50% adelanto y 50% al término"}',
   'Cerrada', DATE_SUB(NOW(), INTERVAL 120 HOUR), DATE_SUB(NOW(), INTERVAL 30 HOUR), DATE_SUB(NOW(), INTERVAL 30 HOUR), NULL, DATE_SUB(NOW(), INTERVAL 30 HOUR), 0,
   'Instalación concluida satisfactoriamente con acta de conformidad firmada.', 1200.00, 0.00, 'Anthony Espinoza Pardo (USR-004)',
   NULL, NULL, NULL, NULL, '[]', NULL, NULL, NULL, NULL, NULL, NULL, 1, 'Operación cerrada y liquidada al 100%. Bloqueada para modificaciones.'),

  (7, 'COT-007', 2, 4, 'Inversiones y Logística del Pacífico S.A.C.', '994123876', 'Calle Las Begonias 320, Of. 501, San Isidro, Lima', '20601897452', 'Empresa / Jurídica',
   'Calle Las Begonias 320, Of. 501, San Isidro, Lima', 'San Isidro, Lima', -12.093100, -77.025600, '-12.093100, -77.025600',
   'Sistema de cableado estructurado Cat6 para nueva sala de servidores.', 2500.00, 0.00, 2500.00, 'PEN',
   '{"validityDays":15,"deliveryTime":"3 días","warrantyMonths":24,"paymentTerms":"60% adelanto y 40% al término"}',
   'Cerrada', DATE_SUB(NOW(), INTERVAL 150 HOUR), DATE_SUB(NOW(), INTERVAL 45 HOUR), NULL, NULL, DATE_SUB(NOW(), INTERVAL 45 HOUR), 0,
   'Certificación de puntos de red entregada en CD y reporte técnico.', 2500.00, 0.00, 'Anthony Espinoza Pardo (USR-004)',
   NULL, NULL, NULL, NULL, '[]', NULL, NULL, NULL, NULL, NULL, NULL, 1, 'Operación comercial cerrada y liquidada.'),

  (8, 'COT-008', 3, 4, 'Sra. Patricia Benavides (Residencial)', '951234876', 'Jr. Monte Umbroso 184, La Molina, Lima', '44521098', 'Persona Natural',
   'Jr. Monte Umbroso 184, La Molina, Lima', 'La Molina, Lima', -12.083300, -76.938900, '-12.083300, -76.938900',
   'Videoportero y cerradura eléctrica para entrada principal.', 1300.00, 0.00, 1300.00, 'PEN',
   '{"validityDays":15,"deliveryTime":"24 horas","warrantyMonths":12,"paymentTerms":"50% adelanto y 50% al término"}',
   'Cerrada', DATE_SUB(NOW(), INTERVAL 180 HOUR), DATE_SUB(NOW(), INTERVAL 70 HOUR), NULL, NULL, DATE_SUB(NOW(), INTERVAL 70 HOUR), 0,
   'Configurado con éxito en 3 teléfonos familiares.', 1300.00, 0.00, 'Anthony Espinoza Pardo (USR-004)',
   NULL, NULL, NULL, NULL, '[]', NULL, NULL, NULL, NULL, NULL, NULL, 1, 'Operación comercial cerrada y liquidada.'),

  (9, 'COT-009', 5, 4, 'Consultorios Médicos Especializados Miraflores', '976541239', 'Av. Larco 743, Miraflores, Lima', '20512398411', 'Empresa / Jurídica',
   'Av. Larco 743, Miraflores, Lima', 'Miraflores, Lima', -12.122800, -77.029800, '-12.122800, -77.029800',
   'Sistema integral de control de acceso y torniquetes para personal médico.', 3700.00, 0.00, 3700.00, 'PEN',
   '{"validityDays":15,"deliveryTime":"7 días","warrantyMonths":12,"paymentTerms":"50% adelanto"}',
   'Rechazada', DATE_SUB(NOW(), INTERVAL 96 HOUR), DATE_SUB(NOW(), INTERVAL 20 HOUR), DATE_SUB(NOW(), INTERVAL 20 HOUR), NULL, DATE_SUB(NOW(), INTERVAL 20 HOUR), 0,
   'Cotización rechazada por la junta directiva.', 0.00, 3700.00, 'Anthony Espinoza Pardo (USR-004)',
   'En seguimiento', DATE_SUB(NOW(), INTERVAL 20 HOUR), 'Anthony Espinoza Pardo (VENDEDOR)', 'Precios altos fuera de presupuesto anual.',
   '[{"id":"hist-10","previousStatus":"En seguimiento","newStatus":"Rechazada","date":"2026-08-24T12:00:00Z","user":"Anthony Espinoza Pardo (VENDEDOR)","reason":"Precios altos fuera de presupuesto anual."}]',
   'Precios altos fuera de presupuesto anual. El cliente indicó que evaluarán una propuesta de menor alcance el próximo trimestre.', DATE_SUB(NOW(), INTERVAL 20 HOUR), 'Anthony Espinoza Pardo (VENDEDOR)', NULL, NULL, NULL, 1, 'Cotización Rechazada. Registro archivado y no modificable.'),

  (10, 'COT-010', 1, 4, 'Cliente Demo - Bodega & Minimarket San José', '987654321', 'Av. Los Próceres 452, Santiago de Surco, Lima', '20554891234', 'Empresa / Jurídica',
   'Av. Los Próceres 452, Santiago de Surco, Lima', 'Santiago de Surco, Lima', -12.112400, -76.989200, '-12.112400, -76.989200',
   'Cotización duplicada por error en número de documento fiscal. En trámite de anulación.', 900.00, 0.00, 900.00, 'PEN',
   '{"validityDays":15,"deliveryTime":"48 horas","warrantyMonths":12,"paymentTerms":"50% adelanto"}',
   'Cancelada', DATE_SUB(NOW(), INTERVAL 60 HOUR), DATE_SUB(NOW(), INTERVAL 10 HOUR), NULL, NULL, DATE_SUB(NOW(), INTERVAL 10 HOUR), 0,
   'Solicitud formal de anulación ingresada y procesada.', 0.00, 900.00, 'Anthony Espinoza Pardo (USR-004)',
   'Por contactar', DATE_SUB(NOW(), INTERVAL 10 HOUR), 'Anthony Espinoza Pardo (VENDEDOR)', 'Duplicidad de cotización por error en número de documento fiscal.',
   '[{"id":"hist-11","previousStatus":"Por contactar","newStatus":"Cancelada","date":"2026-08-24T22:00:00Z","user":"Anthony Espinoza Pardo (VENDEDOR)","reason":"Duplicidad de cotización por error en número de documento fiscal."}]',
   NULL, NULL, NULL, 'Duplicidad de cotización por error en número de documento fiscal.', DATE_SUB(NOW(), INTERVAL 10 HOUR), 'Anthony Espinoza Pardo (VENDEDOR)', 0, NULL),

  (11, 'COT-011', 4, 4, 'Condominio Torres de San Borja', '981290345', 'Av. Aviación 2890, San Borja, Lima', '20498761230', 'Institución / Condominio',
   'Av. Aviación 2890, San Borja, Lima', 'San Borja, Lima', -12.091500, -77.001200, '-12.091500, -77.001200',
   'Propuesta de cableado troncal anterior retirada por obsolescencia técnica del inmueble.', 950.00, 0.00, 950.00, 'PEN',
   '{"validityDays":15,"deliveryTime":"3 días","warrantyMonths":12,"paymentTerms":"50% adelanto"}',
   'Cancelada', DATE_SUB(NOW(), INTERVAL 120 HOUR), DATE_SUB(NOW(), INTERVAL 40 HOUR), NULL, NULL, DATE_SUB(NOW(), INTERVAL 5 HOUR), 0,
   'Expediente dado de baja técnica debido a cambio integral de infraestructura por junta de vecinos.', 0.00, 950.00, 'Anthony Espinoza Pardo (USR-004)',
   'En seguimiento', DATE_SUB(NOW(), INTERVAL 5 HOUR), 'Evert Omar Palacios Morales (ADMIN)', 'Retiro definitivo por desistimiento técnico del condominio.',
   '[{"id":"hist-12","previousStatus":"En seguimiento","newStatus":"Cancelada","date":"2026-08-25T03:00:00Z","user":"Evert Omar Palacios Morales (ADMIN)","reason":"Retiro definitivo por desistimiento técnico del condominio."}]',
   NULL, NULL, NULL, 'Retiro definitivo por desistimiento técnico del condominio.', DATE_SUB(NOW(), INTERVAL 5 HOUR), 'Evert Omar Palacios Morales (ADMIN)', 0, NULL),

  (12, 'COT-012', 2, 4, 'Inversiones y Logística del Pacífico S.A.C.', '994123876', 'Calle Las Begonias 320, Of. 501, San Isidro, Lima', '20601897452', 'Empresa / Jurídica',
   'Calle Las Begonias 320, Of. 501, San Isidro, Lima', 'San Isidro, Lima', -12.093100, -77.025600, '-12.093100, -77.025600',
   'Instalación de alarma industrial con condición especial de pago diferido a 45 días.', 2400.00, 0.00, 2400.00, 'PEN',
   '{"validityDays":30,"deliveryTime":"48 horas","warrantyMonths":24,"paymentTerms":"Condición de Excepción: Pago a 45 días por convenio corporativo"}',
   'Excepción', DATE_SUB(NOW(), INTERVAL 24 HOUR), DATE_SUB(NOW(), INTERVAL 6 HOUR), NULL, NULL, NULL, 0,
   'Aprobación especial por excepción otorgada por Gerencia General para cliente corporativo estratégico.', 0.00, 2400.00, 'Anthony Espinoza Pardo (USR-004)',
   NULL, NULL, NULL, NULL, '[]', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL);

-- 6. Ítems de cotizaciones
INSERT INTO cotizacion_items (cotizacion_id, producto_id, product_name, category, description, quantity, unit_price, subtotal) VALUES
  (1, 1, 'Kit de cámaras de seguridad CCTV HD (4 Canales)', 'CCTV', 'Incluye DVR 4 canales, 4 cámaras HD 1080p, Disco 1TB, cableado y accesorios de fijación.', 2.00, 900.00, 1800.00),
  (2, 5, 'Control de Acceso Biométrico y Tarjeta RFID con software', 'Control de Acceso', 'Lector biométrico de huella y teclado touch.', 3.00, 850.00, 2550.00),
  (2, 8, 'Servicio de Instalación, Configuración y Puesta en Marcha', 'Servicios', 'Configuración de software de asistencias en servidor.', 1.00, 450.00, 450.00),
  (3, 4, 'Sistema de Alarma Inalámbrica Inteligente con discador', 'Alarmas', 'Central inteligente, 3 PIRs, 2 magnéticos y sirena 110dB.', 1.00, 1200.00, 1200.00),
  (3, 3, 'Cámara IP Domo Antivandálica 4MP con Micrófono', 'CCTV', 'Para puerta principal de ingreso.', 1.00, 280.00, 280.00),
  (4, 2, 'Kit de cámaras de seguridad CCTV IP PoE (8 Canales)', 'CCTV', 'NVR 8 canales 4K, 8 cámaras IP y Disco 2TB.', 2.00, 2450.00, 4900.00),
  (4, 7, 'Punto de Red Cat6 estructurado con canalización', 'Redes y Cableado', 'Tendido con cable 100% cobre certificado.', 12.00, 95.00, 1140.00),
  (4, 8, 'Servicio de Instalación, Configuración y Puesta en Marcha', 'Servicios', 'Configuración en caseta de vigilancia y nube.', 1.00, 760.00, 760.00),
  (5, 6, 'Videoportero IP con Pantalla Táctil 7" y App Móvil', 'Control de Acceso', 'Frente de calle y pantalla interior.', 2.00, 980.00, 1960.00),
  (5, 8, 'Servicio de Instalación, Configuración y Puesta en Marcha', 'Servicios', 'Instalación y conexión a cerradura electromagnética.', 1.00, 340.00, 340.00),
  (6, 1, 'Kit de cámaras de seguridad CCTV HD (4 Canales)', 'CCTV', NULL, 1.00, 900.00, 900.00),
  (6, 8, 'Servicio de Instalación, Configuración y Puesta en Marcha', 'Servicios', NULL, 1.00, 300.00, 300.00),
  (7, 7, 'Punto de Red Cat6 estructurado con canalización', 'Redes y Cableado', NULL, 20.00, 95.00, 1900.00),
  (7, 8, 'Servicio de Instalación, Configuración y Puesta en Marcha', 'Servicios', NULL, 1.00, 600.00, 600.00),
  (8, 6, 'Videoportero IP con Pantalla Táctil 7" y App Móvil', 'Control de Acceso', NULL, 1.00, 980.00, 980.00),
  (8, 8, 'Servicio de Instalación, Configuración y Puesta en Marcha', 'Servicios', NULL, 1.00, 320.00, 320.00),
  (9, 5, 'Control de Acceso Biométrico y Tarjeta RFID con software', 'Control de Acceso', 'Torniquete de acero inoxidable y lector facial.', 2.00, 1850.00, 3700.00),
  (10, 1, 'Kit de cámaras de seguridad CCTV HD (4 Canales)', 'CCTV', 'Kit de 4 canales HD.', 1.00, 900.00, 900.00),
  (11, 7, 'Punto de Red Cat6 estructurado con canalización', 'Redes y Cableado', NULL, 10.00, 95.00, 950.00),
  (12, 4, 'Sistema de Alarma Inalámbrica Inteligente con discador', 'Alarmas', NULL, 2.00, 1200.00, 2400.00);

-- 7. Seguimientos iniciales
INSERT INTO seguimientos (cotizacion_id, usuario_id, date, user_name, type, notes) VALUES
  (1, 4, DATE_SUB(NOW(), INTERVAL 52 HOUR), 'Anthony Espinoza Pardo', 'WhatsApp', 'Envío de cotización digital en PDF con detalle técnico de los kits de 4 canales.'),
  (1, 4, DATE_SUB(NOW(), INTERVAL 50 HOUR), 'Anthony Espinoza Pardo', 'Llamada', 'COT-001 – Cliente solicita revisar cantidad de cámaras.'),
  (3, 4, DATE_SUB(NOW(), INTERVAL 26 HOUR), 'Anthony Espinoza Pardo', 'WhatsApp', 'Envío de cotización y video explicativo de la app móvil.'),
  (3, 4, DATE_SUB(NOW(), INTERVAL 8 HOUR), 'Anthony Espinoza Pardo', 'Llamada', 'Aclaración de dudas técnicas sobre autonomía de batería.'),
  (5, 4, DATE_SUB(NOW(), INTERVAL 14 HOUR), 'Anthony Espinoza Pardo', 'WhatsApp', 'Envío de propuesta económica y diagramación de cableado.'),
  (6, 4, DATE_SUB(NOW(), INTERVAL 120 HOUR), 'Anthony Espinoza Pardo', 'Llamada', 'Aprobación de cotización por parte del cliente.'),
  (6, 5, DATE_SUB(NOW(), INTERVAL 40 HOUR), 'Rosa María Martínez Cruz (Cajera)', 'Cambio de Estado', 'Pago total recibido y conciliado con voucher bancario.'),
  (9, 4, DATE_SUB(NOW(), INTERVAL 20 HOUR), 'Anthony Espinoza Pardo', 'Cambio de Estado', 'Estado cambiado a "Rechazada". Motivo: Precios altos fuera de presupuesto anual.'),
  (10, 4, DATE_SUB(NOW(), INTERVAL 10 HOUR), 'Anthony Espinoza Pardo', 'Cambio de Estado', 'Estado cambiado a "Cancelada" por duplicidad de registro.'),
  (11, 4, DATE_SUB(NOW(), INTERVAL 40 HOUR), 'Anthony Espinoza Pardo', 'Cambio de Estado', 'Estado cambiado a "Cancelada" por retiro definitivo de la propuesta.'),
  (12, 1, DATE_SUB(NOW(), INTERVAL 6 HOUR), 'María Elena Pardo Uribe', 'Cambio de Estado', 'Autorización de excepción comercial por Gerencia General.');

-- 8. Pagos iniciales
INSERT INTO pagos (
  cotizacion_id, usuario_id, date, created_at, amount, percentage_of_total, payment_method,
  reference_number, registered_by, notes, voucher_file_name, voucher_file_type, voucher_file_size, is_locked
) VALUES
  (6, 5, DATE_SUB(NOW(), INTERVAL 90 HOUR), DATE_SUB(NOW(), INTERVAL 90 HOUR), 600.00, 50.00, 'Transferencia BCP', 'OP-458921', 'Rosa María Martínez Cruz (CAJERA)', 'Adelanto del 50% con comprobante BCP validado.', 'Voucher_BCP_Adelanto_COT006.png', 'image/png', '245 KB', 1),
  (6, 5, DATE_SUB(NOW(), INTERVAL 30 HOUR), DATE_SUB(NOW(), INTERVAL 30 HOUR), 600.00, 50.00, 'Transferencia BCP', 'OP-459102', 'Rosa María Martínez Cruz (CAJERA)', 'Cancelación del saldo final contra entrega.', 'Voucher_BCP_SaldoFinal_COT006.png', 'image/png', '250 KB', 1),
  (7, 3, DATE_SUB(NOW(), INTERVAL 130 HOUR), DATE_SUB(NOW(), INTERVAL 130 HOUR), 1500.00, 60.00, 'Transferencia BBVA', 'OP-882194', 'Evert Omar Palacios Morales (ADMINISTRADOR)', 'Adelanto 60% según contrato.', 'Comprobante_BBVA_60porc.pdf', 'application/pdf', '412 KB', 1),
  (7, 5, DATE_SUB(NOW(), INTERVAL 45 HOUR), DATE_SUB(NOW(), INTERVAL 45 HOUR), 1000.00, 40.00, 'Transferencia BBVA', 'OP-883012', 'Rosa María Martínez Cruz (CAJERA)', 'Pago de saldo final con factura F001-00241.', 'Comprobante_BBVA_40porc.pdf', 'application/pdf', '390 KB', 1),
  (8, 5, DATE_SUB(NOW(), INTERVAL 160 HOUR), DATE_SUB(NOW(), INTERVAL 160 HOUR), 650.00, 50.00, 'Yape / Plin', 'YP-991204', 'Rosa María Martínez Cruz (CAJERA)', 'Adelanto 50% por Yape validado.', 'Captura_Yape_Adelanto.png', 'image/png', '180 KB', 1),
  (8, 5, DATE_SUB(NOW(), INTERVAL 70 HOUR), DATE_SUB(NOW(), INTERVAL 70 HOUR), 650.00, 50.00, 'Yape / Plin', 'YP-994321', 'Rosa María Martínez Cruz (CAJERA)', 'Saldo 50% contra entrega.', 'Captura_Yape_Saldo.png', 'image/png', '195 KB', 1);

-- 9. Movimientos de Caja Chica (CAJA-001 a CAJA-007)
INSERT INTO caja_chica (
  id, codigo, usuario_id, cotizacion_id, type, category, amount, description, date, created_at, registered_by, voucher_ref, shift, payment_method
) VALUES
  (1, 'CAJA-001', 5, NULL, 'INGRESO', 'Venta de accesorios en mostrador', 185.00, 'Venta en efectivo de 2 fuentes reguladas 12V 5A y 4 pares de video balun HD.', DATE_SUB(NOW(), INTERVAL 4 HOUR), DATE_SUB(NOW(), INTERVAL 4 HOUR), 'Rosa María Martínez Cruz (CAJERA)', 'REC-00142', 'Mañana', 'Efectivo'),
  (2, 'CAJA-002', 5, NULL, 'EGRESO', 'Movilidad y transporte técnico', 45.00, 'Movilidad de brigada técnica para traslado de escalera telescópica a obra en San Isidro.', DATE_SUB(NOW(), INTERVAL 3 HOUR), DATE_SUB(NOW(), INTERVAL 3 HOUR), 'Rosa María Martínez Cruz (CAJERA)', 'VALE-0089', 'Mañana', 'Efectivo'),
  (3, 'CAJA-003', 3, NULL, 'EGRESO', 'Pago a proveedores por falta de stock', 210.00, 'Compra urgente de canaletas Dexson 20x12mm, cajas de paso estancas y tarugos Fisher.', DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR), 'Evert Omar Palacios Morales (ADMINISTRADOR)', 'F002-04819', 'Tarde', 'Efectivo'),
  (4, 'CAJA-004', 5, NULL, 'EGRESO', 'Compras de útiles y oficina', 38.50, 'Compra de papel bond A4 80gr para impresión de cotizaciones y actas de conformidad.', DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_SUB(NOW(), INTERVAL 1 HOUR), 'Rosa María Martínez Cruz (CAJERA)', 'B001-09123', 'Tarde', 'Efectivo'),
  (5, 'CAJA-005', 5, NULL, 'INGRESO', 'Servicio técnico menor / Mantenimiento', 150.00, 'Reconfiguración de acceso remoto Hik-Connect y limpieza preventiva de DVR 4 canales.', DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_SUB(NOW(), INTERVAL 1 HOUR), 'Rosa María Martínez Cruz (CAJERA)', 'REC-00143', 'Tarde', 'Efectivo'),
  (6, 'CAJA-006', 4, NULL, 'INGRESO', 'Venta de accesorios en mostrador', 120.00, 'Venta directa de 1 fuente de poder 12V 10A en gabinete metálico y 2 conectores DC.', DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR), 'Anthony Espinoza Pardo (VENDEDOR)', 'REC-00144', 'Mañana', 'Efectivo'),
  (7, 'CAJA-007', 4, NULL, 'EGRESO', 'Movilidad y transporte técnico', 35.00, 'Movilidad para visita de levantamiento técnico y demostración comercial en Miraflores.', DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_SUB(NOW(), INTERVAL 1 HOUR), 'Anthony Espinoza Pardo (VENDEDOR)', 'VALE-0094', 'Tarde', 'Efectivo');

-- 10. Comprobantes de Facturación (COMP-001 a COMP-003)
INSERT INTO comprobantes_facturacion (
  id, codigo, cotizacion_id, usuario_id, document_type, type_code, series, correlative, document_number, emitter_ruc,
  client_document_type, client_document, client_name, client_address, issue_date, created_at, accepted_at,
  items, subtotal, igv, total_amount, status, sunat_status, sunat_code, sunat_message, registered_by, observations, is_legacy_mock
) VALUES
  (1, 'COMP-001', 7, 5, 'FACTURA', '01', 'F001', 241, 'F001-000241', '20554891234', '6', '20601897452',
   'Inversiones y Logística del Pacífico S.A.C.', 'Calle Las Begonias 320, Of. 501, San Isidro, Lima',
   DATE_SUB(NOW(), INTERVAL 44 HOUR), DATE_SUB(NOW(), INTERVAL 44 HOUR), DATE_SUB(NOW(), INTERVAL 44 HOUR),
   '[{"productName":"Punto de Red Cat6 estructurado con canalización","category":"Redes y Cableado","quantity":20,"unitPrice":95,"subtotal":1900},{"productName":"Servicio de Instalación, Configuración y Puesta en Marcha","category":"Servicios","quantity":1,"unitPrice":600,"subtotal":600}]',
   2118.64, 381.36, 2500.00, 'Aceptado', 'ACEPTADO', '0', 'La Factura F001-000241 ha sido aceptada.', 'Rosa María Martínez Cruz (CAJERA)', 'Factura electrónica emitida al 100% de liquidación de obra.', 1),

  (2, 'COMP-002', 6, 5, 'BOLETA', '03', 'B001', 518, 'B001-000518', '20554891234', '1', '10784512',
   'Dr. Alejandro Morales Ramos', 'Calle Schell 150, Dpto 402, Miraflores, Lima',
   DATE_SUB(NOW(), INTERVAL 29 HOUR), DATE_SUB(NOW(), INTERVAL 29 HOUR), DATE_SUB(NOW(), INTERVAL 29 HOUR),
   '[{"productName":"Kit de cámaras de seguridad CCTV HD (4 Canales)","category":"CCTV","quantity":1,"unitPrice":900,"subtotal":900},{"productName":"Servicio de Instalación, Configuración y Puesta en Marcha","category":"Servicios","quantity":1,"unitPrice":300,"subtotal":300}]',
   1016.95, 183.05, 1200.00, 'Aceptado', 'ACEPTADO', '0', 'La Boleta de Venta B001-000518 ha sido aceptada.', 'Rosa María Martínez Cruz (CAJERA)', 'Boleta de venta electrónica entregada junto con certificado de garantía.', 1),

  (3, 'COMP-003', 7, 3, 'GUIA_REMISION', '09', 'T001', 109, 'T001-000109', '20554891234', '6', '20601897452',
   'Inversiones y Logística del Pacífico S.A.C.', 'Calle Las Begonias 320, Of. 501, San Isidro, Lima',
   DATE_SUB(NOW(), INTERVAL 48 HOUR), DATE_SUB(NOW(), INTERVAL 48 HOUR), DATE_SUB(NOW(), INTERVAL 48 HOUR),
   '[{"productName":"Punto de Red Cat6 estructurado con canalización","category":"Redes y Cableado","quantity":20,"unitPrice":95,"subtotal":1900}]',
   NULL, NULL, 1900.00, 'Aceptado', 'ACEPTADO', '0', 'La Guía de Remisión Electrónica T001-000109 ha sido aceptada.', 'Evert Omar Palacios Morales (ADMINISTRADOR)', 'Traslado de materiales y bobinas UTP Cat6 a sede de San Isidro.', 1);

-- 11. Órdenes de Servicio (OS-001 a OS-003)
INSERT INTO ordenes_servicio (
  id, codigo, cotizacion_id, usuario_id, client_name, client_phone, address, district, coordinates,
  technician_name, salesperson_name, items_to_install, scheduled_date, status, technical_report, completed_at, created_at
) VALUES
  (1, 'OS-001', 6, 3, 'Dr. Alejandro Morales Ramos', '965874123', 'Calle Schell 150, Dpto 402, Miraflores, Lima', 'Miraflores, Lima', '-12.122500, -77.029000',
   'Téc. Jorge Luis Huamán Ríos (Especialista CCTV)', 'Anthony Espinoza Pardo (USR-004)',
   '[{"productName":"Kit de cámaras de seguridad CCTV HD (4 Canales)","quantity":1},{"productName":"Servicio de Instalación, Configuración y Puesta en Marcha","quantity":1}]',
   CURDATE(), 'COMPLETADO',
   'Se realizó el tendido de 4 puntos de video HD con cable UTP 100% cobre y canalización PVC ignífuga. Se instaló 1 DVR Hikvision de 4 canales con disco WD Purple de 1TB y visualización remota operativa al 100%.',
   DATE_SUB(NOW(), INTERVAL 30 HOUR), DATE_SUB(NOW(), INTERVAL 88 HOUR)),

  (2, 'OS-002', 7, 3, 'Inversiones y Logística del Pacífico S.A.C.', '994123876', 'Calle Las Begonias 320, Of. 501, San Isidro, Lima', 'San Isidro, Lima', '-12.093100, -77.025600',
   'Ing. Miguel Ángel Quispe (Redes & Fibra)', 'Anthony Espinoza Pardo (USR-004)',
   '[{"productName":"Punto de Red Cat6 estructurado con canalización","quantity":20},{"productName":"Servicio de Instalación, Configuración y Puesta en Marcha","quantity":1}]',
   CURDATE(), 'COMPLETADO',
   'Instalación y peinado de gabinete de comunicaciones con 20 puntos de red Cat6 certificados con Fluke Networks según norma ANSI/TIA-606-B.',
   DATE_SUB(NOW(), INTERVAL 45 HOUR), DATE_SUB(NOW(), INTERVAL 125 HOUR)),

  (3, 'OS-003', 8, 3, 'Sra. Patricia Benavides (Residencial)', '951234876', 'Jr. Monte Umbroso 184, La Molina, Lima', 'La Molina, Lima', '-12.083300, -76.938900',
   'Téc. Carlos Alberto Salazar (Control de Acceso)', 'Anthony Espinoza Pardo (USR-004)',
   '[{"productName":"Videoportero IP con Pantalla Táctil 7\\\" y App Móvil","quantity":1},{"productName":"Servicio de Instalación, Configuración y Puesta en Marcha","quantity":1}]',
   CURDATE(), 'EN_PROCESO', NULL, NULL, DATE_SUB(NOW(), INTERVAL 12 HOUR));

-- 12. Bitácora de Auditoría (AUD-001 a AUD-008)
INSERT INTO auditoria (
  id, codigo, usuario_id, timestamp, module, category, status, previous_status, entity_id, user_code, user_name, user_role, action, detail
) VALUES
  (1, 'AUD-001', 4, DATE_SUB(NOW(), INTERVAL 1 HOUR), 'Caja Chica', 'Movilidad y transporte técnico', NULL, NULL, 'CAJA-007', 'USR-004', 'Anthony Espinoza Pardo', 'VENDEDOR', 'Registro de Egreso en Caja Chica (CAJA-007)', 'Monto: S/ 35.00 | Categoría: Movilidad y transporte técnico | Turno: Tarde | Ref: VALE-0094 | Concepto: Movilidad para visita de levantamiento técnico en Miraflores.'),
  (2, 'AUD-002', 5, DATE_SUB(NOW(), INTERVAL 1 HOUR), 'Caja Chica', 'Servicio técnico menor / Mantenimiento', NULL, NULL, 'CAJA-005', 'USR-005', 'Rosa María Martínez Cruz', 'CAJERA', 'Registro de Ingreso en Caja Chica (CAJA-005)', 'Monto: S/ 150.00 | Categoría: Servicio técnico menor / Mantenimiento | Turno: Tarde | Ref: REC-00143 | Concepto: Reconfiguración Hik-Connect y limpieza preventiva.'),
  (3, 'AUD-003', 4, DATE_SUB(NOW(), INTERVAL 2 HOUR), 'Caja Chica', 'Venta de accesorios en mostrador', NULL, NULL, 'CAJA-006', 'USR-004', 'Anthony Espinoza Pardo', 'VENDEDOR', 'Registro de Ingreso en Caja Chica (CAJA-006)', 'Monto: S/ 120.00 | Categoría: Venta de accesorios en mostrador | Turno: Mañana | Ref: REC-00144 | Concepto: Venta directa de fuente de poder 12V 10A.'),
  (4, 'AUD-004', 3, DATE_SUB(NOW(), INTERVAL 2 HOUR), 'Caja Chica', 'Pago a proveedores por falta de stock', NULL, NULL, 'CAJA-003', 'USR-003', 'Evert Omar Palacios Morales', 'ADMINISTRADOR', 'Registro de Egreso en Caja Chica (CAJA-003)', 'Monto: S/ 210.00 | Categoría: Pago a proveedores por falta de stock | Turno: Tarde | Ref: F002-04819 | Concepto: Compra urgente de canaletas Dexson y tarugos.'),
  (5, 'AUD-005', 4, DATE_SUB(NOW(), INTERVAL 12 HOUR), 'Cotizaciones', 'Control de Acceso', 'Aceptada', 'En seguimiento', 'COT-002', 'USR-004', 'Anthony Espinoza Pardo', 'VENDEDOR', 'Cambio de Estado de Cotización (COT-002)', 'Estado anterior: "En seguimiento" -> Nuevo estado: "Aceptada" | Cliente: Inversiones y Logística del Pacífico S.A.C.'),
  (6, 'AUD-006', 4, DATE_SUB(NOW(), INTERVAL 18 HOUR), 'Clientes', 'Empresa / Jurídica', 'Activo', NULL, 'CLI-001', 'USR-004', 'Anthony Espinoza Pardo', 'VENDEDOR', 'Actualización de Cliente Jurídico (CLI-001)', 'Cliente: Bodega & Minimarket San José (RUC: 20554891234) | Georreferenciación GPS verificada.'),
  (7, 'AUD-007', 2, DATE_SUB(NOW(), INTERVAL 24 HOUR), 'Productos', 'CCTV', 'Activo', NULL, 'PROD-001', 'USR-002', 'María Elena Pardo Uribe', 'ADMINISTRADOR', 'Actualización de Catálogo y Precios (PROD-001)', 'Producto: Kit de cámaras de seguridad CCTV HD | Precio unitario verificado: S/ 900.00.'),
  (8, 'AUD-008', 1, DATE_SUB(NOW(), INTERVAL 36 HOUR), 'Cotizaciones', 'CCTV', 'Venta Concluida', 'Aceptada', 'COT-006', 'USR-001', 'María Elena Pardo Uribe', 'GERENCIA GENERAL', 'Liquidación y Cierre de Venta (COT-006)', 'Estado anterior: "Aceptada" -> Nuevo estado: "Venta Concluida" | Liquidación exitosa al 100% en Caja.');
