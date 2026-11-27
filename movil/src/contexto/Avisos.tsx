import * as Notifications from 'expo-notifications';
import { useRouter } from 'expo-router';
import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { AppState, Platform } from 'react-native';

import { almacen } from '@/lib/almacen';
import { api } from '@/lib/api';
import { activarPush, mostrarLocal } from '@/lib/notificaciones';
import type { Aviso } from '@/lib/tipos';

const CLAVE_ULTIMO_AVISO = 'bitacora.ultimoAviso';
const CADA_MS = 60_000;

interface RespuestaAvisos {
  no_leidos: number;
  avisos: { data: Aviso[] };
}

interface ContextoAvisos {
  noLeidos: number;
  avisos: Aviso[];
  recargar: () => Promise<void>;
  marcarTodosLeidos: () => Promise<void>;
}

const Contexto = createContext<ContextoAvisos | null>(null);

/**
 * Bandeja de avisos del cliente (confirmaciones, recordatorios, promociones).
 * - Activa el push del celular si la app está compilada (en Expo Go no hay push remoto).
 * - Revisa la bandeja cada minuto y muestra los avisos nuevos como notificación local.
 * - Al tocar una notificación abre la cita correspondiente o la bandeja.
 */
export function ProveedorAvisos({ children }: { children: ReactNode }) {
  const router = useRouter();
  const [avisos, setAvisos] = useState<Aviso[]>([]);
  const [noLeidos, setNoLeidos] = useState(0);
  const pushActivo = useRef(false);

  const recargar = useCallback(async () => {
    try {
      const r = await api.get<RespuestaAvisos>('/avisos');
      setAvisos(r.avisos.data);
      setNoLeidos(r.no_leidos);

      // Avisos que llegaron desde la última revisión: si no hay push, se muestran como notificación local.
      const ultimo = Number((await almacen.leer(CLAVE_ULTIMO_AVISO)) ?? 0);
      const nuevos = r.avisos.data.filter((a) => a.id > ultimo && !a.leido);
      const masReciente = r.avisos.data[0]?.id ?? ultimo;

      if (ultimo > 0 && !pushActivo.current) {
        for (const a of nuevos.slice(0, 3)) {
          await mostrarLocal(a.titulo, a.mensaje, { aviso_id: a.id, ...a.datos });
        }
      }
      if (masReciente > ultimo) {
        await almacen.guardar(CLAVE_ULTIMO_AVISO, String(masReciente));
      }
    } catch {
      // Sin conexión: se intenta en la siguiente revisión.
    }
  }, []);

  const marcarTodosLeidos = useCallback(async () => {
    await api.post('/avisos/leer-todos').catch(() => undefined);
    setNoLeidos(0);
    setAvisos((lista) => lista.map((a) => ({ ...a, leido: true })));
  }, []);

  // Activar push una vez y revisar la bandeja al abrir, cada minuto y al volver a la app.
  useEffect(() => {
    void activarPush().then((ok) => {
      pushActivo.current = ok;
    });
    // La primera revisión se agenda (no se llama directo) para no actualizar estado durante el efecto.
    const primera = setTimeout(() => void recargar(), 0);
    const intervalo = setInterval(() => void recargar(), CADA_MS);
    const estado = AppState.addEventListener('change', (s) => s === 'active' && void recargar());

    return () => {
      clearTimeout(primera);
      clearInterval(intervalo);
      estado.remove();
    };
  }, [recargar]);

  // Al tocar una notificación: abrir la cita o la bandeja.
  useEffect(() => {
    if (Platform.OS === 'web') {
      return;
    }
    const suscripcion = Notifications.addNotificationResponseReceivedListener((respuesta) => {
      const datos = respuesta.notification.request.content.data as { cita_id?: number };
      if (datos?.cita_id) {
        router.push({ pathname: '/cita/[id]', params: { id: String(datos.cita_id) } });
      } else {
        router.push('/avisos');
      }
    });
    return () => suscripcion.remove();
  }, [router]);

  const valor = useMemo(() => ({ noLeidos, avisos, recargar, marcarTodosLeidos }), [noLeidos, avisos, recargar, marcarTodosLeidos]);

  return <Contexto.Provider value={valor}>{children}</Contexto.Provider>;
}

export function useAvisos(): ContextoAvisos {
  const contexto = useContext(Contexto);
  if (!contexto) {
    throw new Error('useAvisos debe usarse dentro de <ProveedorAvisos>');
  }
  return contexto;
}
