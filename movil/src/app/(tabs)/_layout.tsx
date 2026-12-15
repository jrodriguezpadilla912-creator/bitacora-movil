import Ionicons from '@expo/vector-icons/Ionicons';
import { Redirect, Tabs } from 'expo-router';
import type { ComponentProps } from 'react';

import { Cargando } from '@/componentes/ui';
import { useSesion } from '@/contexto/Sesion';
import { useTema } from '@/lib/tema';

type Icono = ComponentProps<typeof Ionicons>['name'];

const pestanas: { nombre: string; titulo: string; icono: Icono }[] = [
  { nombre: 'inicio', titulo: 'Inicio', icono: 'home-outline' },
  { nombre: 'agendar', titulo: 'Agendar', icono: 'add-circle-outline' },
  { nombre: 'catalogo', titulo: 'Catálogo', icono: 'construct-outline' },
  { nombre: 'citas', titulo: 'Mis citas', icono: 'calendar-outline' },
  { nombre: 'membresia', titulo: 'Membresía', icono: 'card-outline' },
  { nombre: 'perfil', titulo: 'Perfil', icono: 'person-outline' },
];

/** Pestañas del cliente con sesión iniciada. Sin sesión, regresa al inicio de sesión. */
export default function PestanasLayout() {
  const { cargando, cliente } = useSesion();
  const t = useTema();

  if (cargando) {
    return <Cargando />;
  }

  if (!cliente) {
    return <Redirect href="/" />;
  }

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: t.primario,
        tabBarInactiveTintColor: t.textoSuave,
        tabBarStyle: { backgroundColor: t.tarjeta, borderTopColor: t.borde },
      }}
    >
      {pestanas.map((p) => (
        <Tabs.Screen
          key={p.nombre}
          name={p.nombre}
          options={{
            title: p.titulo,
            tabBarIcon: ({ color, size }) => <Ionicons name={p.icono} color={typeof color === 'string' ? color : t.textoSuave} size={size} />,
          }}
        />
      ))}
    </Tabs>
  );
}
