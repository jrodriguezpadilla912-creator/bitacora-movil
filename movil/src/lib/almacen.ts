import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';

/**
 * Guarda datos de la sesión. En el celular usa el almacén cifrado del sistema (SecureStore);
 * en el navegador (solo para pruebas) usa localStorage, porque SecureStore no existe en web.
 */
export const almacen = {
  async leer(clave: string): Promise<string | null> {
    if (Platform.OS === 'web') {
      return globalThis.localStorage?.getItem(clave) ?? null;
    }
    return SecureStore.getItemAsync(clave);
  },

  async guardar(clave: string, valor: string): Promise<void> {
    if (Platform.OS === 'web') {
      globalThis.localStorage?.setItem(clave, valor);
      return;
    }
    await SecureStore.setItemAsync(clave, valor);
  },

  async borrar(clave: string): Promise<void> {
    if (Platform.OS === 'web') {
      globalThis.localStorage?.removeItem(clave);
      return;
    }
    await SecureStore.deleteItemAsync(clave);
  },
};
