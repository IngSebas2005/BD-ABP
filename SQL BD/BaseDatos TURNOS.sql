-- crea la base de datos con soporte para caracteres especiales del español.
create database healthflow
    character set utf8mb4
    collate utf8mb4_spanish_ci;
use healthflow;

-- almacena los datos personales y de contacto de los pacientes.
create table paciente (
    id_paciente int auto_increment primary key,
    nombre_paciente varchar(100) not null,
    apellido_paciente varchar(100) not null,
    documento varchar(20) unique not null,
    telefono varchar(15),
    edad int check (edad >= 0 and edad <= 120),
    direccion varchar(255),
    created_at timestamp default current_timestamp ()
);

-- almacena las ramas médicas disponibles en el centro de salud.
create table especialidad (
    id_especialidad int auto_increment primary key,
    nombre_especialidad varchar(100) unique not null
);

-- almacena el personal médico vinculándolo con su especialidad correspondiente.
create table medico (
    id_medico int auto_increment primary key,
    nombre_medico varchar(100) not null,
    apellido_medico varchar(100) not null,
    telefono varchar(15),
    id_especialidad int not null,
    created_at timestamp default current_timestamp (),
    foreign key (id_especialidad) references especialidad (id_especialidad)
    on delete restrict
    on update cascade
);

-- registra los encuentros médicos programados entre pacientes y doctores.
create table cita (
    id_cita int auto_increment primary key,
    fecha date not null,
    hora time not null,
    estado varchar(20) default 'pendiente'
    check (estado in ('pendiente', 'completada', 'cancelada')),
    id_paciente int not null,
    id_medico int not null,
    created_at timestamp default current_timestamp (),
    foreign key (id_paciente) references paciente(id_paciente)
        on delete cascade
        on update cascade,
    foreign key (id_medico) references medico(id_medico)
        on delete restrict
        on update cascade
);

-- gestiona la cola de atención diaria vinculada a cada cita.
create table turno (
    id_turno int auto_increment primary key,
    numero_turno int not null,
    fecha date not null,
    estado varchar(20) default 'pendiente'
    check (estado in ('pendiente', 'en_atencion', 'completado', 'ausente')),
    id_cita int unique not null,
    created_at timestamp default current_timestamp (),
    foreign key (id_cita) references cita(id_cita)
        on delete cascade
        on update cascade
);

-- controla el acceso y los permisos de los empleados en el sistema.
create table usuario (
    id_usuario int auto_increment primary key,
    nombre_usuario varchar(100) not null,
    email varchar(100) unique not null,
    rol varchar(50) default 'admin'
        check (rol in ('admin', 'recepcionista', 'medico')),
    password_hash varchar(255) not null,
    is_active boolean default true,
    created_at timestamp default current_timestamp(),
    last_login timestamp null
);

-- muestra el listado de tablas creadas en la base de datos.
show tables;

-- agiliza la búsqueda de pacientes mediante su identificación.
create index idx_paciente_documento on paciente(documento);

-- optimiza las consultas de citas filtradas por paciente.
create index idx_cita_paciente on cita(id_paciente);

-- optimiza las consultas de citas filtradas por médico.
create index idx_cita_medico on cita(id_medico);

-- agiliza los reportes y agendas médicas basados en fechas.
create index idx_cita_fecha on cita(fecha);

-- optimiza la organización y flujo de turnos numéricos.
create index idx_turno_numero on turno(numero_turno);

-- agiliza el filtrado diario de la cola de atención.
create index idx_turno_fecha on turno(fecha);

delimiter //
-- registra una nueva cita médica y genera su respectivo turno de atención.
create procedure registrar_cita(
    in p_fecha       date,
    in p_hora        time,
    in p_id_paciente int,
    in p_id_medico   int
)
begin
    declare v_id_cita     int;
    declare v_numero_turno int;
    -- valida la existencia de las entidades y la disponibilidad del horario.
    if not exists (select 1 from paciente where id_paciente = p_id_paciente) then
        signal sqlstate '45000' set message_text = 'paciente no encontrado';
    elseif not exists (select 1 from medico where id_medico = p_id_medico) then
        signal sqlstate '45000' set message_text = 'medico no encontrado';
    elseif exists (select 1 from cita where id_medico = p_id_medico and fecha = p_fecha and hora = p_hora) then
        signal sqlstate '45000' set message_text = 'horario no disponible';
    else
        -- inserta la cita y calcula el siguiente número de turno disponible.
        insert into cita (fecha, hora, id_paciente, id_medico, estado) values (p_fecha, p_hora, p_id_paciente, p_id_medico, 'pendiente');
        set v_id_cita = last_insert_id();
        select coalesce(max(numero_turno), 0) + 1 into v_numero_turno from turno where fecha = p_fecha;
        insert into turno (numero_turno, fecha, id_cita, estado) values (v_numero_turno, p_fecha, v_id_cita, 'pendiente');
        select 'cita registrada correctamente' as mensaje, v_id_cita as id_cita, v_numero_turno as turno_assigned;
    end if;
end //
delimiter ;


delimiter //
-- modifica el estado de una cita y actualiza el turno vinculado.
create procedure actualizar_estado_cita(
    in p_id_cita     int,
    in p_nuevo_estado varchar(20)
)
begin
    declare v_id_turno int;
    -- valida que el nuevo estado sea uno de los permitidos por el sistema.
    if p_nuevo_estado not in ('pendiente', 'completada', 'cancelada') then
        signal sqlstate '45000' set message_text = 'estado invalido';
    else
        -- actualiza la cita y sincroniza el estado en la tabla de turnos.
        update cita set estado = p_nuevo_estado where id_cita = p_id_cita;
        select id_turno into v_id_turno from turno where id_cita = p_id_cita limit 1;
        if v_id_turno is not null then
            update turno set estado = case
                when p_nuevo_estado = 'completada' then 'completado'
                when p_nuevo_estado = 'cancelada'  then 'ausente'
                else 'pendiente'
            end
            where id_turno = v_id_turno;
        end if;
        select 'estado actualizado exitosamente' as mensaje;
    end if;
end //
delimiter ;


delimiter //
-- devuelve el historial completo de citas asociadas a un paciente específico.
create procedure obtener_citas_paciente(
    in p_id_paciente int
)
begin
    -- valida la existencia del paciente antes de realizar la consulta.
    if not exists (select 1 from paciente where id_paciente = p_id_paciente) then
        signal sqlstate '45000' set message_text = 'paciente no encontrado';
    else
        -- obtiene los detalles de las citas ordenadas de la más reciente a la más antigua.
        select c.id_cita, c.fecha, c.hora, m.nombre_medico, m.apellido_medico, e.nombre_especialidad as especialidad, c.estado 
        from cita c 
        join medico m on c.id_medico = m.id_medico 
        join especialidad e on m.id_especialidad = e.id_especialidad 
        where c.id_paciente = p_id_paciente 
        order by c.fecha desc;
    end if;
end //
delimiter ;

-- crea la tabla para almacenar el historial de cambios en las citas.
create table auditoria_cita (
    id_auditoria   int       auto_increment primary key,
    id_cita        int,
    accion         varchar(50),
    estado_anterior varchar(20),
    estado_nuevo    varchar(20),
    usuario_id     int,
    fecha_cambio   timestamp default current_timestamp()
);

-- registra un movimiento en la tabla de auditoría tras modificar una cita.
create trigger trg_auditoria_cita after update on cita for each row
begin
    insert into auditoria_cita (id_cita, accion, estado_anterior, estado_nuevo, usuario_id) values (new.id_cita, 'update', old.estado, new.estado, null);
end;

-- evita que se agenden dos citas con el mismo médico en el mismo horario al insertar.
create trigger trg_validar_horario_insert before insert on cita for each row
begin
    if exists (select 1 from cita where id_medico = new.id_medico and fecha = new.fecha and hora = new.hora and estado != 'cancelada') then
        signal sqlstate '45000' set message_text = 'el medico no esta disponible a esa hora';
    end if;
end;

-- evita que se dupliquen los horarios del médico al actualizar una cita existente.
create trigger trg_validar_horario_update before update on cita for each row
begin
    if exists (select 1 from cita where id_medico = new.id_medico and fecha = new.fecha and hora = new.hora and id_cita != new.id_cita and estado != 'cancelada') then
        signal sqlstate '45000' set message_text = 'el medico no esta disponible a esa hora';
    end if;
end;

-- crea las cuentas de usuario para los diferentes roles del sistema.
create user if not exists 'admin_hf'@'localhost' identified by 'admin_secure_pass';
create user if not exists 'recepcionista_hf'@'localhost' identified by 'recep_secure_pass';
create user if not exists 'medico_hf'@'localhost' identified by 'medico_secure_pass';

-- otorga todos los permisos sobre la base de datos al administrador.
grant all privileges on healthflow.* to 'admin_hf'@'localhost';

-- asigna los permisos de gestión de citas y pacientes al recepcionista.
grant select, insert, update on healthflow.paciente to 'recepcionista_hf'@'localhost';
grant select, insert, update on healthflow.cita to 'recepcionista_hf'@'localhost';
grant select, insert, update on healthflow.turno to 'recepcionista_hf'@'localhost';
grant select on healthflow.medico to 'recepcionista_hf'@'localhost';
grant select on healthflow.especialidad to 'recepcionista_hf'@'localhost';

-- asigna los permisos de consulta e historial clínico al médico.
grant select on healthflow.paciente to 'medico_hf'@'localhost';
grant select, update on healthflow.cita to 'medico_hf'@'localhost';
grant select on healthflow.turno to 'medico_hf'@'localhost';
grant select on healthflow.medico to 'medico_hf'@'localhost';

-- recarga los privilegios para aplicar los cambios de permisos de inmediato.
flush privileges;

use healthflow;

-- inserta los registros iniciales de las especialidades médicas.
insert into especialidad (nombre_especialidad) values 
('Cardiología'),
('Pediatría'),
('Medicina General');

-- inserta los médicos asociándolos a sus respectivas especialidades.
insert into medico (nombre_medico, apellido_medico, telefono, id_especialidad) values
('Carlos', 'Mendoza', '555-1234', 1), 
('Laura', 'Gómez', '555-5678', 2),   
('Andrés', 'Castro', '555-9012', 3);  

-- inserta los usuarios iniciales del sistema con sus roles.
insert into usuario (nombre_usuario, email, rol, password_hash, is_active) values
('ana_recepcion', 'ana.lopez@healthflow.com', 'recepcionista', '$2y$10$P091jsdKksj293jsd8123jhdAAW', true),
('dr_carlos', 'carlos.mendoza@healthflow.com', 'medico', '$2y$10$Q123jsdKksj293jsd8123jhdXYZ', true);

-- consulta las tablas para verificar que los datos se guardaron correctamente.
select * from especialidad;
select * from medico;
select * from usuario;
select * from cita;

use healthflow;

-- actualiza la contraseña del usuario administrador del sistema.
update usuario 
set password_hash = '$2y$10$8K9VbXJzM1T7G5R2wP6eO.uF9V3wZ6y7z89012345678901234567' 
where nombre_usuario = 'admin_central';
