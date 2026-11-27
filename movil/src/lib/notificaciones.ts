import Constants from 'expo-constants';
import * as Notifications from 'expo-notifications';
import { AndroidImportance } from 'expo-notifications';
import { Platform } from 'react-native';

import { almacen } from './almacen';
import { api } from './api';

const CLAVE_TOKEN_PUSH = 'bitacora.tokenPush';

// Cómo se muestran las notificaciones cuando la app está abierta.
if (Platform.OS !== 'web') {
  Notifications.setNotificationHandler({
    handleNotification: async () => ({
      shouldPlaySound: true,
      shouldSetBadge: true,
      shouldShowBanner: true,
      shouldShowList: true,
    }),
  });
}

/**
 * Pide permiso de notificaciones y registra este celular en el servidor para recibir push.
 *
 * Importante: las notificaciones push remotas NO funcionan en Expo Go (desde el SDK 53);
 * se necesita la app compilada (APK / build de desarrollo) con un projectId de EAS.
 * En Expo Go esto regresa false y la app sigue funcionando con su bandeja de avisos.
 */
export async function activarPush(): Promise<boolean> {
  if (Platform.OS === 'web') {
    return false;
  }

  try {
    if (Platform.OS === 'android') {
      await Notifications.setNotificationChannelAsync('default', {
        name: 'Avisos del taller',
        importance: AndroidImportance.HIGH,
        vibrationPattern: [0, 250, 250, 250],
      });
    }

    const { status: actual } = await Notifications.getPermissionsAsync();
    const { status } = actual === 'granted' ? { status: actual } : await Notifications.requestPermissionsAsync();

    if (status !== 'granted') {
      return false;
    }

    const projectId = Constants.expoConfig?.extra?.eas?.projectId ?? Constants.easConfig?.projectId;

    if (!projectId) {
      return false; // Expo Go sin proyecto de EAS: solo bandeja de avisos.
    }

    const token = (await Notifications.getExpoPushTokenAsync({ projectId })).data;
    await api.post('/dispositivos', { token, plataforma: Platform.OS });
    await almacen.guardar(CLAVE_TOKEN_PUSH, token);

    return true;
  } catch {
    return false;
  }
}

/** Al cerrar sesión: este celular deja de recibir avisos de la cuenta. */
export async function desactivarPush(): Promise<void> {
  const token = await almacen.leer(CLAVE_TOKEN_PUSH);

  if (token) {
    await api.post('/dispositivos/quitar', { token }).catch(() => undefined);
    await almacen.borrar(CLAVE_TOKEN_PUSH);
  }
}

/**
 * Muestra una notificación local (sí funciona en Expo Go). Se usa cuando la app
 * encuentra avisos nuevos en la bandeja y no hay push remoto disponible.
 */
export async function mostrarLocal(titulo: string, mensaje: string, datos: Record<string, unknown> = {}): Promise<void> {
  if (Platform.OS === 'web') {
    return;
  }

  try {
    const { status } = await Notifications.getPermissionsAsync();
    if (status !== 'granted') {
      return;
    }
    await Notifications.scheduleNotificationAsync({
      content: { title: titulo, body: mensaje, data: datos, sound: true },
      trigger: null,
    });
  } catch {
    // Sin permiso o sin soporte: el aviso igual queda en la bandeja.
  }
}
