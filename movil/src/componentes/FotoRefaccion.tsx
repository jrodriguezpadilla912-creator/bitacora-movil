import Ionicons from '@expo/vector-icons/Ionicons';
import { Image, View } from 'react-native';

import { useTema } from '@/lib/tema';

/** Foto cuadrada de una refacción; si la tienda no subió foto, un ícono de pieza. */
export function FotoRefaccion({ url, nombre, tamano = 64 }: { url: string | null; nombre: string; tamano?: number }) {
  const t = useTema();
  const estilo = { width: tamano, height: tamano, borderRadius: 10, backgroundColor: t.fondo, borderWidth: 1, borderColor: t.borde };

  if (url) {
    return <Image source={{ uri: url }} style={estilo} resizeMode="cover" accessibilityLabel={`Foto de ${nombre}`} />;
  }

  return (
    <View style={[estilo, { alignItems: 'center', justifyContent: 'center' }]} accessibilityLabel={`${nombre} sin foto`}>
      <Ionicons name="cube-outline" size={tamano * 0.45} color={t.textoSuave} />
    </View>
  );
}
