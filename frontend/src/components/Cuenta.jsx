import { useState } from 'react';
import { postJson } from '../lib/api.js';

export default function Cuenta({
  cargandoSesion,
  errorSesion,
  csrfToken,
  usuario,
  onCambiarSesion,
  onReintentarSesion,
}) {
  const [modo, setModo] = useState('login');
  const [alias, setAlias] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [cargando, setCargando] = useState(false);
  const [error, setError] = useState('');

  async function enviar(evento) {
    evento.preventDefault();
    setError('');
    setCargando(true);

    try {
      const registro = modo === 'registro';
      const datos = await postJson(
        registro ? '/api/register.php' : '/api/login.php',
        registro ? { alias, email, password } : { email, password },
        csrfToken,
      );
      onCambiarSesion(datos.usuario, datos.csrf_token);
      setPassword('');
    } catch (e) {
      setError(e.message);
    } finally {
      setCargando(false);
    }
  }

  async function cerrarSesion() {
    setError('');
    setCargando(true);
    try {
      await postJson('/api/logout.php', {}, csrfToken);
      onCambiarSesion(null, '');
      await onReintentarSesion();
    } catch (e) {
      setError(e.message);
    } finally {
      setCargando(false);
    }
  }

  if (cargandoSesion) {
    return <section className="tarjeta" aria-busy="true"><p role="status">Comprobando sesión…</p></section>;
  }

  if (errorSesion) {
    return (
      <section className="tarjeta">
        <p className="aviso error" role="alert">{errorSesion}</p>
        <button type="button" onClick={onReintentarSesion}>Reintentar</button>
      </section>
    );
  }

  if (usuario) {
    return (
      <section className="tarjeta cuenta">
        <div>
          <h2>Hola, {usuario.alias}</h2>
          <p>{usuario.email}</p>
        </div>
        <button type="button" onClick={cerrarSesion} disabled={cargando}>
          {cargando ? 'Cerrando sesión…' : 'Cerrar sesión'}
        </button>
        {error && <p className="aviso error" role="alert">{error}</p>}
      </section>
    );
  }

  const registro = modo === 'registro';

  return (
    <section className="tarjeta cuenta">
      <h2>{registro ? 'Crear cuenta' : 'Iniciar sesión'}</h2>
      <div className="cuenta-modos" aria-label="Tipo de acceso">
        <button
          type="button"
          aria-pressed={!registro}
          onClick={() => { setModo('login'); setError(''); }}
        >
          Iniciar sesión
        </button>
        <button
          type="button"
          aria-pressed={registro}
          onClick={() => { setModo('registro'); setError(''); }}
        >
          Crear cuenta
        </button>
      </div>
      <form className="cuenta-form" onSubmit={enviar}>
        {registro && (
          <label>
            Alias
            <input
              autoComplete="nickname"
              maxLength={30}
              required
              value={alias}
              onChange={(evento) => setAlias(evento.target.value)}
            />
          </label>
        )}
        <label>
          Correo
          <input
            autoComplete="email"
            type="email"
            required
            value={email}
            onChange={(evento) => setEmail(evento.target.value)}
          />
        </label>
        <label>
          Contraseña
          <input
            autoComplete={registro ? 'new-password' : 'current-password'}
            type="password"
            required
            value={password}
            onChange={(evento) => setPassword(evento.target.value)}
          />
        </label>
        {error && <p className="aviso error" role="alert">{error}</p>}
        <button type="submit" disabled={cargando}>
          {cargando ? 'Enviando…' : registro ? 'Crear cuenta' : 'Entrar'}
        </button>
      </form>
    </section>
  );
}
