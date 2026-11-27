import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { Platform } from 'react-native';

import { almacen } from '@/lib/almacen';
import { alPerderSesion, api, usarToken } from '@/lib/api';
import { desactivarPush } from '@/lib/notificaciones';
import type { Cliente, Negocio } from '@/lib/tipos';

const CLAVE_TOKEN = 'bitacora.token';
const CLAVE_NEGOCIO = 'bitacora.negocio';

interface RespuestaSesion {
  token: string;
  cliente: Cliente;
  negocio: Negocio;
}

interface DatosRegistro {
  nombre: string;
  email: string;
  telefono?: string;
  unidad?: string;
  password: string;
  password_confirmation: string;
}

interface Sesion {
  cargando: boolean;
  negocio: Negocio | null;
  cliente: Cliente | null;
  /** Busca la refaccionaria por su código y la recuerda. */
  elegirNegocio: (codigo: string) => Promise<Negocio>;
  /** Olvida la refaccionaria elegida (para entrar a otra). */
  cambiarNegocio: () => Promise<void>;
  entrar: (email: string, password: string) => Promise<void>;
  registrarse: (datos: DatosRegistro) => Promise<void>;
  salir: () => Promise<void>;
  /** Vuelve a pedir datos del cliente (puntos, membresía) y del negocio. */
  refrescar: () => Promise<void>;
}

const ContextoSesion = createContext<Sesion | null>(null);

const dispositivo = () => `App ${Platform.OS === 'ios' ? 'iPhone' : Platform.OS === 'android' ? 'Android' : 'web'}`;

export function ProveedorSesion({ children }: { children: ReactNode }) {
  const [cargando, setCargando] = useState(true);
  const [negocio, setNegocio] = useState<Negocio | null>(null);
  const [cliente, setCliente] = useState<Cliente | null>(null);

  const cerrarLocal = useCallback(async () => {
    usarToken(null);
    setCliente(null);
    await almacen.borrar(CLAVE_TOKEN);
  }, []);

  const guardarSesion = useCallback(async (r: RespuestaSesion) => {
    usarToken(r.token);
    await almacen.guardar(CLAVE_TOKEN, r.token);
    await almacen.guardar(CLAVE_NEGOCIO, r.negocio.codigo);
    setNegocio(r.negocio);
    setCliente(r.cliente);
  }, []);

  const refrescar = useCallback(async () => {
    const r = await api.get<{ cliente: Cliente; negocio: Negocio }>('/yo');
    setCliente(r.cliente);
    setNegocio(r.negocio);
  }, []);

  // Al abrir la app: recuperar la refaccionaria elegida y la sesión guardada.
  useEffect(() => {
    alPerderSesion(() => void cerrarLocal());

    (async () => {
      try {
        const [token, codigo] = await Promise.all([almacen.leer(CLAVE_TOKEN), almacen.leer(CLAVE_NEGOCIO)]);

        if (token) {
          usarToken(token);
          await refrescar().catch(() => cerrarLocal());
        }

        if (codigo && !token) {
          const r = await api.get<{ data: Negocio }>(`/negocios/${codigo}`).catch(() => null);
          setNegocio(r?.data ?? null);
        }
      } finally {
        setCargando(false);
      }
    })();
  }, [cerrarLocal, refrescar]);

  const valor = useMemo<Sesion>(() => ({
    cargando,
    negocio,
    cliente,
    elegirNegocio: async (codigo) => {
      const limpio = codigo.trim().toLowerCase();
      const r = await api.get<{ data: Negocio }>(`/negocios/${encodeURIComponent(limpio)}`);
      await almacen.guardar(CLAVE_NEGOCIO, r.data.codigo);
      setNegocio(r.data);
      return r.data;
    },
    cambiarNegocio: async () => {
      await cerrarLocal();
      await almacen.borrar(CLAVE_NEGOCIO);
      setNegocio(null);
    },
    entrar: async (email, password) => {
      const r = await api.post<RespuestaSesion>(`/negocios/${negocio?.codigo}/login`, { email, password, dispositivo: dispositivo() });
      await guardarSesion(r);
    },
    registrarse: async (datos) => {
      const r = await api.post<RespuestaSesion>(`/negocios/${negocio?.codigo}/registro`, { ...datos, dispositivo: dispositivo() });
      await guardarSesion(r);
    },
    salir: async () => {
      await desactivarPush();
      await api.post('/logout').catch(() => undefined);
      await cerrarLocal();
    },
    refrescar,
  }), [cargando, negocio, cliente, cerrarLocal, guardarSesion, refrescar]);

  return <ContextoSesion.Provider value={valor}>{children}</ContextoSesion.Provider>;
}

export function useSesion(): Sesion {
  const sesion = useContext(ContextoSesion);
  if (!sesion) {
    throw new Error('useSesion debe usarse dentro de <ProveedorSesion>');
  }
  return sesion;
}
