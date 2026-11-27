import { API_URL } from './config';

/** Error de la API con el mensaje en español que manda el servidor, listo para mostrar. */
export class ApiError extends Error {
  constructor(
    message: string,
    public status: number,
    public errores: Record<string, string[]> = {},
    public motivo?: string,
  ) {
    super(message);
  }

  /** Primer mensaje de validación de un campo (para mostrarlo debajo del campo). */
  campo(nombre: string): string | undefined {
    return this.errores[nombre]?.[0];
  }
}

type Metodo = 'GET' | 'POST' | 'PATCH';

let tokenActual: string | null = null;
let alExpirarSesion: (() => void) | null = null;

export function usarToken(token: string | null): void {
  tokenActual = token;
}

/** Qué hacer cuando el servidor dice que la sesión ya no sirve (token vencido o cuenta desactivada). */
export function alPerderSesion(callback: () => void): void {
  alExpirarSesion = callback;
}

async function pedir<T>(metodo: Metodo, ruta: string, cuerpo?: unknown): Promise<T> {
  let respuesta: Response;

  try {
    respuesta = await fetch(`${API_URL}/api/v1${ruta}`, {
      method: metodo,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(tokenActual ? { Authorization: `Bearer ${tokenActual}` } : {}),
      },
      body: cuerpo === undefined ? undefined : JSON.stringify(cuerpo),
    });
  } catch {
    throw new ApiError('No hay conexión con el servidor. Revisa tu internet e intenta de nuevo.', 0);
  }

  const datos = await respuesta.json().catch(() => ({}));

  if (!respuesta.ok) {
    const error = new ApiError(
      datos.message ?? 'Ocurrió un error. Intenta de nuevo.',
      respuesta.status,
      datos.errors ?? {},
      datos.motivo,
    );

    if (tokenActual && (respuesta.status === 401 || (respuesta.status === 403 && datos.motivo))) {
      alExpirarSesion?.();
    }

    throw error;
  }

  return datos as T;
}

export const api = {
  get: <T>(ruta: string) => pedir<T>('GET', ruta),
  post: <T>(ruta: string, cuerpo?: unknown) => pedir<T>('POST', ruta, cuerpo ?? {}),
  patch: <T>(ruta: string, cuerpo: unknown) => pedir<T>('PATCH', ruta, cuerpo),
};
