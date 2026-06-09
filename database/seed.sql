INSERT INTO autores (nombre, nacionalidad)
VALUES
    ('Robert C. Martin', 'Estados Unidos'),
    ('Abraham Silberschatz', 'Estados Unidos'),
    ('Andrew S. Tanenbaum', 'Países Bajos')
ON CONFLICT DO NOTHING;

INSERT INTO categorias (nombre, descripcion)
VALUES
    ('Ingeniería de software', 'Arquitectura, patrones y buenas prácticas.'),
    ('Base de datos', 'Diseño, administración y consultas SQL.'),
    ('Redes y seguridad', 'Redes, sistemas distribuidos y seguridad informática.')
ON CONFLICT (nombre) DO NOTHING;

INSERT INTO estudiantes (matricula, nombre, carrera, cuatrimestre, correo)
VALUES
    ('IDGS91001', 'María Fernanda López', 'Ingeniería en Desarrollo y Gestión de Software', 9, 'maria.lopez@utp.edu.mx'),
    ('IDGS91002', 'Carlos Ibarra Moreno', 'Ingeniería en Desarrollo y Gestión de Software', 9, 'carlos.ibarra@utp.edu.mx'),
    ('IDGS91003', 'Ana Sofía Ríos', 'Ingeniería en Desarrollo y Gestión de Software', 9, 'ana.rios@utp.edu.mx')
ON CONFLICT (matricula) DO NOTHING;

INSERT INTO usuarios (nombre, correo, password_hash, rol)
VALUES
    ('Administrador Biblioteca', 'admin@biblioteca.local', '$2y$10$3zqPc3pG4Uf9kIBN4HvfjeqLw35uYqERmg5.Hoj/5eWzKyftI4VTu', 'admin')
ON CONFLICT (correo) DO NOTHING;

INSERT INTO libros (titulo, isbn, autor_id, categoria_id, editorial, anio_publicacion, total_ejemplares, disponibles, ubicacion)
SELECT 'Arquitectura limpia', '9780134494166', a.id, c.id, 'Pearson', 2017, 5, 5, 'A-01'
FROM autores a, categorias c
WHERE a.nombre = 'Robert C. Martin' AND c.nombre = 'Ingeniería de software'
ON CONFLICT (isbn) DO NOTHING;

INSERT INTO libros (titulo, isbn, autor_id, categoria_id, editorial, anio_publicacion, total_ejemplares, disponibles, ubicacion)
SELECT 'Database System Concepts', '9780078022159', a.id, c.id, 'McGraw-Hill', 2019, 4, 4, 'B-03'
FROM autores a, categorias c
WHERE a.nombre = 'Abraham Silberschatz' AND c.nombre = 'Base de datos'
ON CONFLICT (isbn) DO NOTHING;

INSERT INTO libros (titulo, isbn, autor_id, categoria_id, editorial, anio_publicacion, total_ejemplares, disponibles, ubicacion)
SELECT 'Sistemas distribuidos', '9780132392273', a.id, c.id, 'Pearson', 2017, 3, 3, 'C-02'
FROM autores a, categorias c
WHERE a.nombre = 'Andrew S. Tanenbaum' AND c.nombre = 'Redes y seguridad'
ON CONFLICT (isbn) DO NOTHING;
