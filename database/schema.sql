CREATE TABLE IF NOT EXISTS autores (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(160) NOT NULL,
    nacionalidad VARCHAR(100),
    fecha_nacimiento DATE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS categorias (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL UNIQUE,
    descripcion TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS estudiantes (
    id SERIAL PRIMARY KEY,
    matricula VARCHAR(40) NOT NULL UNIQUE,
    nombre VARCHAR(160) NOT NULL,
    carrera VARCHAR(160),
    cuatrimestre SMALLINT,
    correo VARCHAR(160) UNIQUE,
    telefono VARCHAR(30),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS usuarios (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(160) NOT NULL,
    correo VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255),
    rol VARCHAR(40) NOT NULL DEFAULT 'bibliotecario',
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    CONSTRAINT usuarios_rol_check CHECK (rol IN ('admin', 'bibliotecario', 'consulta'))
);

CREATE TABLE IF NOT EXISTS libros (
    id SERIAL PRIMARY KEY,
    titulo VARCHAR(220) NOT NULL,
    isbn VARCHAR(40) UNIQUE,
    autor_id INTEGER REFERENCES autores(id) ON UPDATE CASCADE ON DELETE SET NULL,
    categoria_id INTEGER REFERENCES categorias(id) ON UPDATE CASCADE ON DELETE SET NULL,
    editorial VARCHAR(160),
    anio_publicacion INTEGER,
    total_ejemplares INTEGER NOT NULL DEFAULT 1,
    disponibles INTEGER NOT NULL DEFAULT 1,
    ubicacion VARCHAR(120),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    CONSTRAINT libros_ejemplares_check CHECK (total_ejemplares >= 0),
    CONSTRAINT libros_disponibles_check CHECK (disponibles >= 0 AND disponibles <= total_ejemplares)
);

CREATE TABLE IF NOT EXISTS prestamos (
    id SERIAL PRIMARY KEY,
    libro_id INTEGER NOT NULL REFERENCES libros(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    estudiante_id INTEGER NOT NULL REFERENCES estudiantes(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    usuario_prestamo_id INTEGER REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE SET NULL,
    usuario_devolucion_id INTEGER REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE SET NULL,
    fecha_prestamo DATE NOT NULL DEFAULT CURRENT_DATE,
    fecha_limite DATE NOT NULL,
    fecha_devolucion DATE,
    estado VARCHAR(20) NOT NULL DEFAULT 'activo',
    estado_ejemplar VARCHAR(60),
    observaciones TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    CONSTRAINT prestamos_estado_check CHECK (estado IN ('activo', 'devuelto', 'vencido')),
    CONSTRAINT prestamos_fechas_check CHECK (fecha_limite >= fecha_prestamo)
);

CREATE INDEX IF NOT EXISTS idx_libros_titulo ON libros USING gin (to_tsvector('spanish', titulo));
CREATE INDEX IF NOT EXISTS idx_prestamos_estado ON prestamos (estado);
CREATE INDEX IF NOT EXISTS idx_prestamos_fecha_limite ON prestamos (fecha_limite);
CREATE INDEX IF NOT EXISTS idx_prestamos_estudiante ON prestamos (estudiante_id);
CREATE INDEX IF NOT EXISTS idx_prestamos_libro ON prestamos (libro_id);
