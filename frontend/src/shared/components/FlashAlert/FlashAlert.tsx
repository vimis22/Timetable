import type { FlashMessage } from '@/shared/hooks/useFlashMessage';
import { Alert } from '../Alert/Alert';

interface FlashAlertProps {
  message: FlashMessage | null;
  onDismiss: () => void;
}

/** Renders the message from useFlashMessage, or nothing. */
export function FlashAlert({ message, onDismiss }: FlashAlertProps) {
  if (!message) return null;
  return <Alert type={message.type} onDismiss={onDismiss}>{message.text}</Alert>;
}
