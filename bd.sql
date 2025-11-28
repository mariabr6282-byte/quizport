Criar base de dados
CREATE DATABASE IF NOT EXISTS quiz_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;
 
USE quiz_db;
 
-- =====================================
-- TABELA: Utilizadores Normais
-- =====================================
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
 
-- =====================================
-- TABELA: Administradores
-- =====================================
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
 
-- =====================================
-- TABELA: Perguntas
-- =====================================
CREATE TABLE IF NOT EXISTS questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  text TEXT NOT NULL,
  type ENUM('tf','mc') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
 
-- =====================================
-- TABELA: Escolhas / Opções
-- =====================================
CREATE TABLE IF NOT EXISTS choices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_id INT NOT NULL,
  text VARCHAR(255) NOT NULL,
  is_correct TINYINT(1) DEFAULT 0,
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);
 
-- =====================================
-- TABELA: Tentativas / Resultados
-- =====================================
CREATE TABLE IF NOT EXISTS attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  score INT NOT NULL,
  total INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
 
-- =====================================
-- TABELA: Respostas
-- =====================================
CREATE TABLE IF NOT EXISTS answers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  choice_id INT DEFAULT NULL,
  is_correct TINYINT(1) DEFAULT 0,
  FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
  FOREIGN KEY (choice_id) REFERENCES choices(id) ON DELETE SET NULL
);
 
-- =====================================
-- VIEW: Ranking dos Utilizadores
-- =====================================
CREATE OR REPLACE VIEW ranking_view AS
SELECT 
    u.id AS user_id,
    u.username,
    IFNULL(MAX(a.score),0) AS best_score,
    IFNULL(MAX(a.total),0) AS total_questions,
    COUNT(a.id) AS total_attempts,
    MAX(a.created_at) AS last_played
FROM users u
LEFT JOIN attempts a ON u.id = a.user_id
GROUP BY u.id, u.username
ORDER BY best_score DESC, last_played ASC;
 
-- =====================================
-- VIEW: Estatísticas das Perguntas
-- =====================================
CREATE OR REPLACE VIEW question_stats AS
SELECT 
    q.id AS question_id,
    q.text AS question_text,
    COUNT(ans.id) AS total_answers,
    SUM(ans.is_correct) AS correct_answers,
    SUM(CASE WHEN ans.is_correct = 0 THEN 1 ELSE 0 END) AS wrong_answers,
    ROUND((SUM(ans.is_correct) / NULLIF(COUNT(ans.id), 0)) * 100, 2) AS correct_rate
FROM questions q
LEFT JOIN answers ans ON q.id = ans.question_id
GROUP BY q.id, q.text
ORDER BY correct_rate DESC;
 