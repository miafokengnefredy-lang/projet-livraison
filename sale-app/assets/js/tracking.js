// Basic client tracking polling (used by tracking pages).
import { getJson } from "./ajax.js";

export function startTracking({ orderNumber, endpoint, onUpdate, intervalMs = 10000 }) {
  let stopped = false;

  async function tick() {
    if (stopped) return;
    try {
      const data = await getJson(`${endpoint}?order=${encodeURIComponent(orderNumber)}`);
      onUpdate?.(data);
    } catch (e) {
      // Silent by default; UI can decide what to do in onUpdate
      onUpdate?.({ success: false, error: String(e) });
    } finally {
      if (!stopped) setTimeout(tick, intervalMs);
    }
  }

  tick();
  return () => {
    stopped = true;
  };
}

