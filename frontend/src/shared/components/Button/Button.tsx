import type { ButtonHTMLAttributes, ReactNode } from 'react';
import { Link } from 'react-router-dom';
import styles from './Button.module.css';

export type ButtonVariant = 'primary' | 'secondary' | 'danger' | 'success';

interface CommonProps {
  variant?: ButtonVariant;
  children: ReactNode;
}

type ButtonProps = CommonProps & ButtonHTMLAttributes<HTMLButtonElement> & { to?: undefined };
type LinkProps = CommonProps & { to: string };

/** A button, or a link that looks like one when `to` is given. */
export function Button(props: ButtonProps | LinkProps) {
  const { variant = 'primary', children } = props;
  const className = `${styles.button} ${styles[variant]}`;

  if (props.to !== undefined) {
    return <Link to={props.to} className={className}>{children}</Link>;
  }
  const { variant: _variant, children: _children, to: _to, type = 'button', ...rest } = props;
  return <button type={type} className={className} {...rest}>{children}</button>;
}
