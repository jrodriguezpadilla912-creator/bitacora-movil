import { useFocusEffect } from 'expo-router';
import { useCallback, useState } from 'react';

import { ApiError } from './api';

/**
 * Carga datos de la API cada vez que la pantalla se muestra, con soporte para "jalar para actualizar".
 */
export function useCarga<T>(cargar: () => Promise<T>) {
  const [datos, setDatos] = useState<T | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [actualizando, setActualizando] = useState(false);

  const recargar = useCallback(async () => {
    setActualizando(true);
    try {
      setDatos(await cargar());
      setError(null);
    } catch (e) {
      setError(e instanceof ApiError ? e.message : 'No se pudo cargar la información.');
    } finally {
      setActualizando(false);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  useFocusEffect(
    useCallback(() => {
      void recargar();
    }, [recargar]),
  );

  return { datos, error, actualizando, recargar, cargandoPrimeraVez: datos === null && error === null };
}
