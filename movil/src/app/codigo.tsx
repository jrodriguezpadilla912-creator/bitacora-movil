import { useRouter } from 'expo-router';
import { useState } from 'react';
import { View } from 'react-native';

import { Boton, Campo, MensajeError, Pantalla, Texto, Titulo } from '@/componentes/ui';
import { useSesion } from '@/contexto/Sesion';
import { ApiError } from '@/lib/api';

/** Primera pantalla: el cliente escribe el código de su refaccionaria. */
export default function Codigo() {
  const { elegirNegocio } = useSesion();
  const router = useRouter();
  const [codigo, setCodigo] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [buscando, setBuscando] = useState(false);

  const continuar = async () => {
    if (!codigo.trim()) {
      setError('Escribe el código que te dieron en la refaccionaria.');
      return;
    }
    setBuscando(true);
    setError(null);
    try {
      const negocio = await elegirNegocio(codigo);
      if (!negocio.disponible) {
        setError(`${negocio.nombre} no tiene la app disponible por el momento.`);
        return;
      }
      router.replace('/entrar');
    } catch (e) {
      setError(e instanceof ApiError && e.status === 404 ? 'No encontramos una refaccionaria con ese código.' : (e as Error).message);
    } finally {
      setBuscando(false);
    }
  };

  return (
    <Pantalla>
      <View style={{ flex: 1, justifyContent: 'center', gap: 20 }}>
        <View style={{ gap: 8 }}>
          <Titulo>Bitácora Móvil</Titulo>
          <Texto suave>
            El taller de tu refaccionaria en tu celular: agenda servicios, consulta tu membresía y junta puntos.
          </Texto>
        </View>
        <Campo
          etiqueta="Código de tu refaccionaria"
          placeholder="Ej. el-trailero"
          autoCapitalize="none"
          autoCorrect={false}
          value={codigo}
          onChangeText={setCodigo}
          onSubmitEditing={continuar}
          returnKeyType="go"
        />
        <MensajeError mensaje={error} />
        <Boton titulo="Continuar" alPresionar={continuar} cargando={buscando} />
        <Texto suave estilo={{ textAlign: 'center' }}>Pide el código en el mostrador de tu refaccionaria.</Texto>
      </View>
    </Pantalla>
  );
}
