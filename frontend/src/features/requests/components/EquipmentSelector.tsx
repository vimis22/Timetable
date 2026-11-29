import { EQUIPMENT_OPTIONS } from '../constants';
import styles from './EquipmentSelector.module.css';

interface EquipmentSelectorProps {
  /** Selected equipment → quantity. */
  value: Record<string, number>;
  onChange: (value: Record<string, number>) => void;
}

/** Equipment checkboxes; each checked item gets a quantity field (1–100). */
export function EquipmentSelector({ value, onChange }: EquipmentSelectorProps) {
  const toggle = (item: string) => {
    const { [item]: _removed, ...rest } = value;
    onChange(item in value ? rest : { ...value, [item]: 1 });
  };

  const setQuantity = (item: string, quantity: number) =>
    onChange({ ...value, [item]: Math.min(100, Math.max(1, quantity || 1)) });

  return (
    <>
      <div className={styles.options}>
        {EQUIPMENT_OPTIONS.map((item) => (
          <label key={item} className={styles.option}>
            <input type="checkbox" checked={item in value} onChange={() => toggle(item)} />
            {item}
          </label>
        ))}
      </div>
      {Object.entries(value).map(([item, quantity]) => (
        <div key={item} className={styles.quantity}>
          <label htmlFor={`qty-${item}`}>{item} quantity</label>
          <input id={`qty-${item}`} type="number" min={1} max={100} value={quantity}
                 onChange={(e) => setQuantity(item, Number(e.target.value))} />
        </div>
      ))}
    </>
  );
}
