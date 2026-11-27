import type { ReactNode } from 'react';
import {
  ActivityIndicator,
  Image,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
  type TextInputProps,
  type ViewStyle,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { useSesion } from '@/contexto/Sesion';
import { useTema } from '@/lib/tema';

/** Contenedor de pantalla con margen seguro, scroll y "jalar para actualizar" opcional. */
export function Pantalla({ children, alActualizar, actualizando = false, sinScroll = false }: {
  children: ReactNode;
  alActualizar?: () => void;
  actualizando?: boolean;
  sinScroll?: boolean;
}) {
  const t = useTema();

  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: t.fondo }} edges={['top', 'left', 'right']}>
      {sinScroll ? (
        <View style={estilos.contenido}>{children}</View>
      ) : (
        <ScrollView
          contentContainerStyle={estilos.contenido}
          keyboardShouldPersistTaps="handled"
          refreshControl={alActualizar ? <RefreshControl refreshing={actualizando} onRefresh={alActualizar} tintColor={t.primario} /> : undefined}
        >
          {children}
        </ScrollView>
      )}
    </SafeAreaView>
  );
}

export function Titulo({ children, chico = false }: { children: ReactNode; chico?: boolean }) {
  const t = useTema();
  return <Text style={[chico ? estilos.titulo2 : estilos.titulo, { color: t.texto }]}>{children}</Text>;
}

export function Texto({ children, suave = false, estilo }: { children: ReactNode; suave?: boolean; estilo?: object }) {
  const t = useTema();
  return <Text style={[estilos.texto, { color: suave ? t.textoSuave : t.texto }, estilo]}>{children}</Text>;
}

export function Boton({ titulo, alPresionar, cargando = false, variante = 'primario', deshabilitado = false }: {
  titulo: string;
  alPresionar: () => void;
  cargando?: boolean;
  variante?: 'primario' | 'secundario' | 'peligro';
  deshabilitado?: boolean;
}) {
  const t = useTema();
  const fondo = variante === 'primario' ? t.primario : 'transparent';
  const color = variante === 'primario' ? t.textoSobrePrimario : variante === 'peligro' ? t.peligro : t.texto;
  const inactivo = deshabilitado || cargando;

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ disabled: inactivo, busy: cargando }}
      onPress={alPresionar}
      disabled={inactivo}
      style={({ pressed }) => [
        estilos.boton,
        { backgroundColor: fondo, borderColor: variante === 'primario' ? fondo : variante === 'peligro' ? t.peligro : t.borde },
        (pressed || inactivo) && { opacity: 0.6 },
      ]}
    >
      {cargando ? <ActivityIndicator color={color} /> : <Text style={[estilos.botonTexto, { color }]}>{titulo}</Text>}
    </Pressable>
  );
}

export function Campo({ etiqueta, error, ...props }: TextInputProps & { etiqueta: string; error?: string }) {
  const t = useTema();

  return (
    <View style={{ gap: 6 }}>
      <Text style={[estilos.etiqueta, { color: t.texto }]}>{etiqueta}</Text>
      <TextInput
        placeholderTextColor={t.textoSuave}
        style={[estilos.campo, { color: t.texto, backgroundColor: t.tarjeta, borderColor: error ? t.peligro : t.borde }]}
        {...props}
      />
      {error ? <Text style={[estilos.chico, { color: t.peligro }]}>{error}</Text> : null}
    </View>
  );
}

export function Tarjeta({ children, estilo, colorBorde }: { children: ReactNode; estilo?: ViewStyle; colorBorde?: string }) {
  const t = useTema();
  return (
    <View style={[estilos.tarjeta, { backgroundColor: t.tarjeta, borderColor: colorBorde ?? t.borde }, estilo]}>
      {children}
    </View>
  );
}

export function Insignia({ texto, color }: { texto: string; color: string }) {
  return (
    <View style={[estilos.insignia, { borderColor: color }]}>
      <Text style={[estilos.chico, { color, fontWeight: '600' }]}>{texto}</Text>
    </View>
  );
}

/** Logo y nombre de la refaccionaria: la "personalización" que ve el cliente. */
export function EncabezadoMarca({ subtitulo }: { subtitulo?: string }) {
  const t = useTema();
  const { negocio } = useSesion();

  if (!negocio) {
    return null;
  }

  return (
    <View style={{ alignItems: 'center', gap: 10, marginBottom: 8 }}>
      {negocio.logo_url ? (
        <Image source={{ uri: negocio.logo_url }} style={estilos.logo} accessibilityLabel={`Logo de ${negocio.nombre}`} />
      ) : (
        <View style={[estilos.logo, { backgroundColor: t.primario, alignItems: 'center', justifyContent: 'center' }]}>
          <Text style={{ color: t.textoSobrePrimario, fontSize: 34, fontWeight: '700' }}>{negocio.nombre.charAt(0)}</Text>
        </View>
      )}
      <Text style={[estilos.titulo, { color: t.texto, textAlign: 'center' }]}>{negocio.nombre}</Text>
      {subtitulo ? <Texto suave estilo={{ textAlign: 'center' }}>{subtitulo}</Texto> : null}
    </View>
  );
}

export function Cargando() {
  const t = useTema();
  return (
    <View style={{ flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: t.fondo }}>
      <ActivityIndicator size="large" color={t.primario} />
    </View>
  );
}

export function MensajeError({ mensaje }: { mensaje?: string | null }) {
  const t = useTema();
  if (!mensaje) {
    return null;
  }
  return (
    <View style={[estilos.alerta, { borderColor: t.peligro }]} accessibilityRole="alert">
      <Text style={[estilos.texto, { color: t.peligro }]}>{mensaje}</Text>
    </View>
  );
}

export function Vacio({ texto }: { texto: string }) {
  return <Texto suave estilo={{ textAlign: 'center', paddingVertical: 24 }}>{texto}</Texto>;
}

export const estilos = StyleSheet.create({
  contenido: { padding: 20, gap: 16, paddingBottom: 40, flexGrow: 1 },
  titulo: { fontSize: 24, fontWeight: '700' },
  titulo2: { fontSize: 18, fontWeight: '700' },
  texto: { fontSize: 15, lineHeight: 21 },
  chico: { fontSize: 13 },
  etiqueta: { fontSize: 14, fontWeight: '600' },
  campo: { borderWidth: 1, borderRadius: 10, paddingHorizontal: 14, paddingVertical: 12, fontSize: 16 },
  boton: { borderWidth: 1, borderRadius: 10, paddingVertical: 14, alignItems: 'center', justifyContent: 'center', minHeight: 50 },
  botonTexto: { fontSize: 16, fontWeight: '700' },
  tarjeta: { borderWidth: 1, borderRadius: 14, padding: 16, gap: 8 },
  insignia: { borderWidth: 1, borderRadius: 999, paddingHorizontal: 10, paddingVertical: 3, alignSelf: 'flex-start' },
  logo: { width: 84, height: 84, borderRadius: 20 },
  alerta: { borderWidth: 1, borderRadius: 10, padding: 12 },
});
