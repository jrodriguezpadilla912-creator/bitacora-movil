import Ionicons from '@expo/vector-icons/Ionicons';
import { Link, useRouter } from 'expo-router';
import { Pressable, Text, View } from 'react-native';

import { useAvisos } from '@/contexto/Avisos';

import { TarjetaCita } from '@/componentes/TarjetaCita';
import { Boton, EncabezadoMarca, MensajeError, Pantalla, Tarjeta, Texto, Titulo } from '@/componentes/ui';
import { useSesion } from '@/contexto/Sesion';
import { api } from '@/lib/api';
import { fechaCorta } from '@/lib/fechas';
import { useTema } from '@/lib/tema';
import type { Cita, Paginado } from '@/lib/tipos';
import { useCarga } from '@/lib/useCarga';

export default function InicioCliente() {
  const { cliente, negocio, refrescar } = useSesion();
  const t = useTema();
  const router = useRouter();
  const { noLeidos, recargar: recargarAvisos } = useAvisos();
  const { datos: proximas, error, actualizando, recargar } = useCarga(() => api.get<Paginado<Cita>>('/citas?tipo=proximas'));

  if (!cliente || !negocio) {
    return null;
  }

  const membresia = cliente.membresia;
  const proxima = proximas?.data[0];
  const hoy = negocio.horarios.find((h) => h.dia_semana === new Date().getDay());

  return (
    <Pantalla alActualizar={() => { void refrescar(); void recargar(); void recargarAvisos(); }} actualizando={actualizando}>
      <EncabezadoMarca />
      <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }}>
        <Titulo chico>{`Hola, ${cliente.nombre.split(' ')[0]}`}</Titulo>
        <Link href="/avisos" asChild>
          <Pressable accessibilityRole="button" accessibilityLabel={`Avisos, ${noLeidos} sin leer`} hitSlop={10} style={{ padding: 6 }}>
            <Ionicons name="notifications-outline" size={26} color={t.texto} />
            {noLeidos > 0 ? (
              <View style={{ position: 'absolute', top: 0, right: 0, minWidth: 18, height: 18, borderRadius: 9, paddingHorizontal: 4, backgroundColor: t.primario, alignItems: 'center', justifyContent: 'center' }}>
                <Text style={{ color: t.textoSobrePrimario, fontSize: 11, fontWeight: '700' }}>{noLeidos > 9 ? '9+' : String(noLeidos)}</Text>
              </View>
            ) : null}
          </Pressable>
        </Link>
      </View>

      <View style={{ flexDirection: 'row', gap: 12 }}>
        <Tarjeta estilo={{ flex: 1, backgroundColor: t.primario, borderColor: t.primario }}>
          <Texto estilo={{ color: t.textoSobrePrimario, opacity: 0.85 }}>Puntos</Texto>
          <Texto estilo={{ color: t.textoSobrePrimario, fontSize: 30, fontWeight: '800' }}>{String(cliente.puntos)}</Texto>
        </Tarjeta>
        <Tarjeta estilo={{ flex: 1 }}>
          <Texto suave>Visitas al taller</Texto>
          <Texto estilo={{ fontSize: 30, fontWeight: '800' }}>{String(cliente.visitas)}</Texto>
        </Tarjeta>
      </View>

      <Link href="/(tabs)/membresia" asChild>
        <Pressable accessibilityRole="button">
          <Tarjeta colorBorde={membresia?.plan.color ?? undefined}>
            <Texto suave>Membresía</Texto>
            {membresia ? (
              <>
                <Texto estilo={{ fontSize: 18, fontWeight: '700' }}>{membresia.plan.nombre}</Texto>
                <Texto suave>{`Vigente hasta el ${fechaCorta(membresia.fecha_fin)} · ${membresia.dias_restantes} días`}</Texto>
              </>
            ) : (
              <Texto>Aún no tienes membresía. Conoce los planes con descuentos y puntos extra →</Texto>
            )}
          </Tarjeta>
        </Pressable>
      </Link>

      <Titulo chico>Tu próxima cita</Titulo>
      <MensajeError mensaje={error} />
      {proxima ? <TarjetaCita cita={proxima} /> : <Texto suave>No tienes citas próximas.</Texto>}
      <Boton titulo="Agendar un servicio" alPresionar={() => router.push('/(tabs)/agendar')} />

      <Tarjeta>
        <Texto suave>Horario de hoy</Texto>
        <Texto>{hoy?.abierto ? `Abierto de ${hoy.abre} a ${hoy.cierra}` : 'Hoy está cerrado'}</Texto>
        {negocio.contacto.direccion ? <Texto suave>{negocio.contacto.direccion}</Texto> : null}
        {negocio.contacto.telefono ? <Texto suave>{`Tel. ${negocio.contacto.telefono}`}</Texto> : null}
      </Tarjeta>
    </Pantalla>
  );
}
