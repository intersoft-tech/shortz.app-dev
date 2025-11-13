-- Upewnij się, że używasz odpowiedniego silnika i kodowania
-- CREATE DATABASE IF NOT EXISTS videomaster_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE videomaster_db;

-- --------------------------------------------------------
-- Tabela: users (Użytkownicy)
-- --------------------------------------------------------
CREATE TABLE users (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('client', 'admin', 'editor') NOT NULL DEFAULT 'client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: pricing (Cennik i Opcje)
-- --------------------------------------------------------
CREATE TABLE pricing (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(100) NOT NULL UNIQUE COMMENT 'Np. Marketing, Vlog, 3D Animation',
    base_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    options_price JSON NULL COMMENT 'Słownik opcji dodatkowych i ich cen, np. {"color_correction": 150.00, "subtitles": 100.00}',
    is_active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: orders (Zamówienia)
-- --------------------------------------------------------
CREATE TABLE orders (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) UNSIGNED NOT NULL,
    editor_id INT(11) UNSIGNED NULL COMMENT 'Montażysta przypisany do zamówienia',
    type VARCHAR(100) NOT NULL COMMENT 'Typ usługi z tabeli pricing',
    options JSON NULL COMMENT 'Wybrane opcje klienta i ich cena z chwili zamówienia',
    length VARCHAR(50) NULL COMMENT 'Oczekiwana długość materiału',
    description TEXT NULL,
    price DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'paid', 'in_progress', 'review', 'done', 'cancelled') NOT NULL DEFAULT 'pending',
    payment_status ENUM('unpaid', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid',
    order_folder VARCHAR(255) NULL COMMENT 'Ścieżka do unikalnego folderu zamówienia',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (editor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: order_files (Pliki Zamówień)
-- --------------------------------------------------------
CREATE TABLE order_files (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT(11) UNSIGNED NOT NULL,
    user_id INT(11) UNSIGNED NOT NULL COMMENT 'Kto przesłał plik (klient/montażysta)',
    filename VARCHAR(255) NOT NULL,
    filepath VARCHAR(255) NOT NULL COMMENT 'Pełna ścieżka w systemie plików (np. /uploads/order_1234/filename.mp4)',
    file_type ENUM('source', 'result') NOT NULL DEFAULT 'source' COMMENT 'Plik źródłowy od klienta lub wynikowy od montażysty',
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: messages (Wiadomości - Chat do zamówienia)
-- --------------------------------------------------------
CREATE TABLE messages (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT(11) UNSIGNED NOT NULL,
    sender_id INT(11) UNSIGNED NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: feedback (Opinie/Oceny)
-- --------------------------------------------------------
CREATE TABLE feedback (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT(11) UNSIGNED NOT NULL UNIQUE,
    user_id INT(11) UNSIGNED NOT NULL COMMENT 'Klient, który wystawił opinię',
    editor_id INT(11) UNSIGNED NULL COMMENT 'Montażysta, który wykonał zlecenie',
    rating TINYINT(1) NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabela: status_history (Historia Zmian Statusów)
-- --------------------------------------------------------
CREATE TABLE status_history (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT(11) UNSIGNED NOT NULL,
    old_status VARCHAR(50) NULL,
    new_status VARCHAR(50) NOT NULL,
    changed_by INT(11) UNSIGNED NULL COMMENT 'Użytkownik, który zmienił status (admin/editor/system)',
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- WSTĘPNE DANE
-- --------------------------------------------------------

-- Hasło dla admin@example.com to: password123 (bcrypt hash)
-- Hasło dla editor@example.com to: password123 (bcrypt hash)
-- Hasło dla client@example.com to: password123 (bcrypt hash)
INSERT INTO users (name, email, password_hash, role) VALUES
('Admin Główny', 'admin@example.com', '$2y$10$w09u73X9.hB05hLzKzKx0Oa5w1O.bO5x1A9g1v1G5u5u.O6kO3sS7Q.', 'admin'),
('Montażysta Pro', 'editor@example.com', '$2y$10$w09u73X9.hB05hLzKzKx0Oa5w1O.bO5x1A9g1v1G5u5u.O6kO3sS7Q.', 'editor'),
('Klient Testowy', 'client@example.com', '$2y$10$w09u73X9.hB05hLzKzKx0Oa5w1O.bO5x1A9g1v1G5u5u.O6kO3sS7Q.', 'client');

-- Wstępne dane cennika
INSERT INTO pricing (type, base_price, options_price) VALUES
('Wideo Marketing', 500.00, '{"color_correction": 150.00, "subtitles": 100.00, "sound_design": 200.00}'),
('Vlog / YouTube', 250.00, '{"color_correction": 75.00, "intro_outro": 50.00}'),
('Animacja 2D', 800.00, '{"voice_over": 300.00, "character_design": 400.00}');

-- Wstępne przykładowe zamówienie (dla Montażysty Pro)
SET @admin_id = (SELECT id FROM users WHERE email = 'admin@example.com');
SET @editor_id = (SELECT id FROM users WHERE email = 'editor@example.com');
SET @client_id = (SELECT id FROM users WHERE email = 'client@example.com');

INSERT INTO orders (user_id, editor_id, type, options, length, description, price, status, payment_status, order_folder) VALUES
(@client_id, @editor_id, 'Wideo Marketing', '{"color_correction": 150.00, "subtitles": 100.00}', '2-3 minuty', 'Potrzebny klip promocyjny na social media z dynamicznym montażem.', 750.00, 'in_progress', 'paid', 'order_1');

INSERT INTO status_history (order_id, old_status, new_status, changed_by) VALUES
(1, NULL, 'pending', @client_id),
(1, 'pending', 'paid', @client_id),
(1, 'paid', 'in_progress', @admin_id);

-- Wstępne wiadomości
INSERT INTO messages (order_id, sender_id, message) VALUES
(1, @client_id, 'Czy to zamówienie jest już przydzielone?');

-- Wstępne pliki (Klient wysłał materiały źródłowe)
INSERT INTO order_files (order_id, user_id, filename, filepath, file_type) VALUES
(1, @client_id, 'raw_footage_01.mp4', 'uploads/order_1/raw_footage_01.mp4', 'source'),
(1, @client_id, 'script.docx', 'uploads/order_1/script.docx', 'source');

COMMIT;