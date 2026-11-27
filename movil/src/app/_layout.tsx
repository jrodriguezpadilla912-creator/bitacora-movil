import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import type { ReactNode } from 'react';

import { ProveedorAvisos } from '@/contexto/Avisos';
import { ProveedorSesion, useSesion } from '@/contexto/Sesion';
import { useTema } from '@/lib/tema';

/** La bandeja de avisos y el push solo funcionan con sesión iniciada. */
function ConAvisos({ children }: { children: ReactNode }) {
  const { cliente } = useSesion();
  return cliente ? <ProveedorAvisos key={cliente.id}>{children}</ProveedorAvisos> : <>{children}</>;
}

function Navegacion() {
  const t = useTema();

  return (
    <ConAvisos>
      <StatusBar style={t.oscuro ? 'light' : 'dark'} />
      <Stack
        screenOptions={{
          headerShown: false,
          contentStyle: { backgroundColor: t.fondo },
          headerStyle: { backgroundColor: t.tarjeta },
          headerTintColor: t.texto,
        }}
      >
        <Stack.Screen name="cita/[id]" options={{ headerShown: true, title: 'Detalle de la cita', presentation: 'modal' }} />
        <Stack.Screen name="avisos" options={{ headerShown: true, title: 'Avisos' }} />
      </Stack>
    </ConAvisos>
  );
}

export default function RootLayout() {
  return (
    <ProveedorSesion>
      <Navegacion />
    </ProveedorSesion>
  );
}
