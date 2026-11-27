import { Redirect } from 'expo-router';

import { Cargando } from '@/componentes/ui';
import { useSesion } from '@/contexto/Sesion';

/** Decide a dónde va el usuario al abrir la app. */
export default function Inicio() {
  const { cargando, negocio, cliente } = useSesion();

  if (cargando) {
    return <Cargando />;
  }

  if (cliente) {
    return <Redirect href="/(tabs)/inicio" />;
  }

  return <Redirect href={negocio ? '/entrar' : '/codigo'} />;
}
