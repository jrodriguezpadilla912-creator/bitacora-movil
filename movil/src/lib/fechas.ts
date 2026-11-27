/** Formato de fechas en español sin depender de Intl (no siempre completo en el celular). */

const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
const DIAS_CORTOS = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const MESES_CORTOS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

const dos = (n: number) => String(n).padStart(2, '0');

/** Acepta ISO ("2026-11-30T10:00:00-06:00"), "2026-11-30 10:00" o "2026-11-30". */
export function aFecha(valor: string): Date {
  if (/^\d{4}-\d{2}-\d{2}$/.test(valor)) {
    const [a, m, d] = valor.split('-').map(Number);
    return new Date(a, m - 1, d);
  }
  if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/.test(valor)) {
    const [f, h] = valor.split(' ');
    const [a, m, d] = f.split('-').map(Number);
    const [hh, mm] = h.split(':').map(Number);
    return new Date(a, m - 1, d, hh, mm);
  }
  return new Date(valor);
}

/** "2026-11-30" */
export function claveDia(fecha: Date): string {
  return `${fecha.getFullYear()}-${dos(fecha.getMonth() + 1)}-${dos(fecha.getDate())}`;
}

/** "10:30" */
export function hora(valor: string | Date): string {
  const f = typeof valor === 'string' ? aFecha(valor) : valor;
  return `${dos(f.getHours())}:${dos(f.getMinutes())}`;
}

/** "lunes 30 de noviembre" */
export function fechaLarga(valor: string | Date): string {
  const f = typeof valor === 'string' ? aFecha(valor) : valor;
  return `${DIAS[f.getDay()]} ${f.getDate()} de ${MESES[f.getMonth()]}`;
}

/** "30 nov 2026" */
export function fechaCorta(valor: string | Date): string {
  const f = typeof valor === 'string' ? aFecha(valor) : valor;
  return `${f.getDate()} ${MESES_CORTOS[f.getMonth()]} ${f.getFullYear()}`;
}

/** Para los botones de día: { semana: "lun", dia: "30", mes: "nov" } */
export function partesDia(fecha: Date): { semana: string; dia: string; mes: string } {
  return { semana: DIAS_CORTOS[fecha.getDay()], dia: String(fecha.getDate()), mes: MESES_CORTOS[fecha.getMonth()] };
}

/** Los próximos `n` días a partir de hoy. */
export function proximosDias(n: number): Date[] {
  const hoy = new Date();
  hoy.setHours(0, 0, 0, 0);
  return Array.from({ length: n }, (_, i) => new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() + i));
}

export function dinero(cantidad: number): string {
  return `$${cantidad.toLocaleString('es-MX', { maximumFractionDigits: 0 })}`;
}

export function duracion(minutos: number): string {
  if (minutos < 60) {
    return `${minutos} min`;
  }
  const h = Math.floor(minutos / 60);
  const m = minutos % 60;
  return m ? `${h} h ${m} min` : `${h} h`;
}
