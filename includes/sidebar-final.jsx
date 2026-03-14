import { useState } from "react";

const glowShadow = "0 0 0 3px rgba(37,99,235,0.30), 0 0 20px rgba(37,99,235,0.55), 0 4px 16px rgba(37,99,235,0.4)";
const glowShadowHover = "0 0 0 4px rgba(37,99,235,0.45), 0 0 28px rgba(37,99,235,0.7), 0 6px 22px rgba(37,99,235,0.55)";
const blueBg = "linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)";

const NavIcon = ({ active, children, onClick }) => (
  <button
    onClick={onClick}
    style={{
      width: 40, height: 40, borderRadius: 11,
      background: active ? "rgba(37,99,235,0.18)" : "transparent",
      border: active ? "1px solid rgba(37,99,235,0.35)" : "1px solid transparent",
      display: "flex", alignItems: "center", justifyContent: "center",
      cursor: "pointer", color: active ? "#60a5fa" : "#4b5563",
      transition: "all 0.18s ease",
      boxShadow: active ? "0 0 12px rgba(37,99,235,0.15)" : "none",
    }}
    onMouseEnter={e => {
      if (!active) {
        e.currentTarget.style.background = "rgba(37,99,235,0.1)";
        e.currentTarget.style.color = "#93c5fd";
      }
    }}
    onMouseLeave={e => {
      if (!active) {
        e.currentTarget.style.background = "transparent";
        e.currentTarget.style.color = "#4b5563";
      }
    }}
  >
    {children}
  </button>
);

// Logo como grade de quadradinhos (igual à imagem)
const LogoSVG = () => (
  <svg viewBox="0 0 24 24" fill="none" width={20} height={20}>
    <rect x="3"  y="3"  width="7" height="7" rx="1.5" fill="#fff" opacity="0.95" />
    <rect x="14" y="3"  width="7" height="7" rx="1.5" fill="#fff" opacity="0.95" />
    <rect x="3"  y="14" width="7" height="7" rx="1.5" fill="#fff" opacity="0.95" />
    <rect x="14" y="14" width="7" height="7" rx="1.5" fill="#fff" opacity="0.95" />
  </svg>
);

const icons = [
  {
    id: "clock",
    el: <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.8} strokeLinecap="round" strokeLinejoin="round" width={20} height={20}><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>,
  },
  {
    id: "headset",
    el: <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.8} strokeLinecap="round" strokeLinejoin="round" width={20} height={20}><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>,
  },
  {
    id: "cart",
    el: <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.8} strokeLinecap="round" strokeLinejoin="round" width={20} height={20}><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>,
  },
  {
    id: "chart",
    el: <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.8} strokeLinecap="round" strokeLinejoin="round" width={20} height={20}><path d="M18 20V10M12 20V4M6 20v-6"/></svg>,
  },
  {
    id: "list",
    el: <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.8} strokeLinecap="round" strokeLinejoin="round" width={20} height={20}><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>,
  },
  {
    id: "settings",
    el: <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.8} strokeLinecap="round" strokeLinejoin="round" width={20} height={20}><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>,
  },
];

export default function Sidebar() {
  const [active, setActive] = useState("clock");

  return (
    <div style={{
      minHeight: "100vh",
      background: "#0a0d14",
      display: "flex",
      alignItems: "center",
      justifyContent: "center",
    }}>
      <div style={{
        display: "flex",
        flexDirection: "column",
        alignItems: "center",
        justifyContent: "space-between",
        width: 64,
        minHeight: 580,
        background: "linear-gradient(180deg, #141824 0%, #111520 100%)",
        borderRadius: 20,
        padding: "18px 0",
        boxShadow: "0 8px 40px rgba(0,0,0,0.55), inset 0 1px 0 rgba(255,255,255,0.05)",
        border: "1px solid rgba(255,255,255,0.06)",
      }}>

        {/* ── TOPO: Logo (quadrado arredondado) + seta ── */}
        <div style={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 8 }}>

          {/* LOGO — border-radius quadrado arredondado, mesmo glow do AD */}
          <div
            style={{
              width: 42,
              height: 42,
              borderRadius: 14,           // ← canto arredondado (não círculo)
              background: blueBg,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              cursor: "pointer",
              boxShadow: glowShadow,
              transition: "box-shadow 0.22s ease, transform 0.22s ease",
            }}
            onMouseEnter={e => {
              e.currentTarget.style.boxShadow = glowShadowHover;
              e.currentTarget.style.transform = "scale(1.06)";
            }}
            onMouseLeave={e => {
              e.currentTarget.style.boxShadow = glowShadow;
              e.currentTarget.style.transform = "scale(1)";
            }}
          >
            <LogoSVG />
          </div>

          {/* Seta collapse */}
          <button style={{
            width: 26, height: 26, borderRadius: "50%",
            background: "rgba(37,99,235,0.08)",
            border: "1px solid rgba(37,99,235,0.22)",
            display: "flex", alignItems: "center", justifyContent: "center",
            cursor: "pointer", color: "#3b82f6",
            transition: "background 0.2s",
          }}
            onMouseEnter={e => e.currentTarget.style.background = "rgba(37,99,235,0.2)"}
            onMouseLeave={e => e.currentTarget.style.background = "rgba(37,99,235,0.08)"}
          >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.4}
              strokeLinecap="round" strokeLinejoin="round" width={12} height={12}>
              <path d="M15 18l-6-6 6-6" />
            </svg>
          </button>
        </div>

        {/* ── MEIO: Ícones de navegação ── */}
        <nav style={{
          display: "flex", flexDirection: "column",
          alignItems: "center", gap: 6,
          flex: 1, justifyContent: "center",
        }}>
          {icons.map(({ id, el }) => (
            <NavIcon key={id} active={active === id} onClick={() => setActive(id)}>
              {el}
            </NavIcon>
          ))}
        </nav>

        {/* ── BASE: Botão AD (círculo) com mesmo glow ── */}
        <div
          style={{
            width: 42,
            height: 42,
            borderRadius: "50%",            // ← círculo
            background: blueBg,
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
            cursor: "pointer",
            fontWeight: 700,
            fontSize: 13,
            color: "#fff",
            letterSpacing: "0.06em",
            userSelect: "none",
            boxShadow: glowShadow,
            transition: "box-shadow 0.22s ease, transform 0.22s ease",
          }}
          onMouseEnter={e => {
            e.currentTarget.style.boxShadow = glowShadowHover;
            e.currentTarget.style.transform = "scale(1.06)";
          }}
          onMouseLeave={e => {
            e.currentTarget.style.boxShadow = glowShadow;
            e.currentTarget.style.transform = "scale(1)";
          }}
        >
          AD
        </div>
      </div>
    </div>
  );
}
