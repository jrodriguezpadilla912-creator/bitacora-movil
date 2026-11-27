/** Tipos de las respuestas de la API de Bitácora Móvil (/api/v1). */

export interface Horario {
  dia: string;
  dia_semana: number;
  abierto: boolean;
  abre: string | null;
  cierra: string | null;
}

export interface Negocio {
  codigo: string;
  nombre: string;
  descripcion: string | null;
  logo_url: string | null;
  colores: { primario: string; secundario: string };
  contacto: { telefono: string | null; email: string | null; direccion: string | null };
  horarios: Horario[];
  puntos_por_visita: number;
  disponible: boolean;
}

export interface PlanMembresia {
  id: number;
  nombre: string;
  descripcion: string | null;
  precio: number;
  duracion: string;
  duracion_meses: number;
  descuento_refacciones: number;
  descuento_servicios: number;
  multiplicador_puntos: number;
  beneficios: string[];
  color: string | null;
}

export interface Membresia {
  id: number;
  estado: 'activa' | 'programada' | 'vencida' | 'cancelada';
  estado_texto: string;
  fecha_inicio: string;
  fecha_fin: string;
  dias_restantes: number;
  plan: PlanMembresia;
}

export interface Cliente {
  id: number;
  nombre: string;
  email: string;
  telefono: string | null;
  empresa: string | null;
  unidad: string | null;
  puntos: number;
  visitas: number;
  avisos_no_leidos: number;
  membresia: Membresia | null;
}

export interface Aviso {
  id: number;
  tipo: string;
  titulo: string;
  mensaje: string;
  datos: { cita_id?: number };
  leido: boolean;
  fecha: string;
}

export interface Mecanico {
  id: number;
  nombre: string;
  puesto: string;
  foto_url: string | null;
}

export interface Servicio {
  id: number;
  nombre: string;
  descripcion: string | null;
  duracion_minutos: number;
  precio: number;
  mecanicos?: Mecanico[];
}

export type EstadoCita = 'pendiente' | 'confirmada' | 'en_servicio' | 'terminada' | 'cancelada' | 'no_asistio';

export interface Cita {
  id: number;
  inicio: string;
  fin: string;
  estado: EstadoCita;
  estado_texto: string;
  servicio?: Servicio;
  mecanico?: Mecanico | null;
  precio: number;
  notas_cliente: string | null;
  notas_taller: string | null;
  puntos_otorgados: number;
  se_puede_cancelar: boolean;
  motivo_cancelacion: string | null;
}

export interface HorarioLibre {
  inicio: string; // "2026-11-30 10:00"
  hora: string;
  fin: string;
  mecanicos: Mecanico[];
}

export interface MovimientoPuntos {
  id: number;
  fecha: string;
  puntos: number;
  concepto: string;
}

export interface Paginado<T> {
  data: T[];
  meta?: { current_page: number; last_page: number; total: number };
}
