import { Navigate, Route, Routes } from 'react-router-dom';
import type { Area } from '@/shared/feature';
import { LoginPage, RequireRole, homePathFor, useAuth } from '@/features/user';
import { AREAS } from './areas';
import { AreaLayout } from './AreaLayout';
import { routesFor } from './routes';

export function App() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />

      {(Object.keys(AREAS) as Area[]).map((area) => (
        <Route
          key={area}
          path={`/${area}`}
          element={<RequireRole role={AREAS[area].role}><AreaLayout area={area} /></RequireRole>}
        >
          {routesFor(area).map((route) =>
            route.path === ''
              ? <Route key="index" index element={route.element} />
              : <Route key={route.path} path={route.path} element={route.element} />,
          )}
        </Route>
      ))}

      <Route path="*" element={<HomeRedirect />} />
    </Routes>
  );
}

/** Unknown URLs go to the user's start page, or to login. */
function HomeRedirect() {
  const { user, checking } = useAuth();
  if (checking) return null;
  return <Navigate to={user ? homePathFor(user.role) : '/login'} replace />;
}
