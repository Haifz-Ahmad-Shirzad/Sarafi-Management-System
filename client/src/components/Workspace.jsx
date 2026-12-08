import { useEffect, useRef, useState } from 'react'
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import {
  LuArrowLeftRight,
  LuChartNoAxesCombined,
  LuChevronDown,
  LuExternalLink,
  LuLayoutDashboard,
  LuLogOut,
  LuMenu,
  LuShieldCheck,
  LuUsers,
  LuX,
} from 'react-icons/lu'
import toast from 'react-hot-toast'
import { getApiError } from '../api'
import { useAuth } from '../auth'
import { useLocale } from '../locale'
import { NotificationCenter } from './NotificationCenter'
import { useDismissablePopover } from './useDismissablePopover'

const navigation = [
  { to: '/', label: 'overview', icon: LuLayoutDashboard, permission: 'transactions.view', end: true },
  { to: '/customers', label: 'customers', icon: LuUsers, permission: 'customers.view' },
  { to: '/transactions', label: 'transactions', icon: LuArrowLeftRight, permission: 'transactions.view' },
  { to: '/reports', label: 'reports', icon: LuChartNoAxesCombined, permission: 'reports.view' },
  { to: '/team', label: 'team', icon: LuShieldCheck, permission: 'users.manage' },
]

const pageNames = {
  '/': 'dashboard',
  '/customers': 'customers',
  '/transactions': 'transactions',
  '/reports': 'reports',
  '/team': 'usersTitle',
}

export function Workspace() {
  const { user, can, logout } = useAuth()
  const { t, locale, setLocale } = useLocale()
  const navigate = useNavigate()
  const location = useLocation()
  const [mobileOpen, setMobileOpen] = useState(false)
  const menuTriggerRef = useRef(null)
  const profilePopover = useDismissablePopover()
  const pageKey = pageNames[location.pathname] || 'dashboard'
  const closeMobileMenu = () => {
    setMobileOpen(false)
    menuTriggerRef.current?.focus()
  }

  useEffect(() => {
    if (!mobileOpen) return undefined

    const firstLink = document.querySelector('#workspace-sidebar .nav-link')
    firstLink?.focus()
    const handleEscape = (event) => {
      if (event.key === 'Escape') closeMobileMenu()
    }
    document.addEventListener('keydown', handleEscape)
    return () => document.removeEventListener('keydown', handleEscape)
  }, [mobileOpen])

  const handleLogout = async () => {
    try {
      await logout()
    } catch (error) {
      toast.error(getApiError(error, t('error')))
    } finally {
      navigate('/login', { replace: true })
    }
  }

  return (
    <div className="workspace">
      <aside
        id="workspace-sidebar"
        className={`sidebar ${mobileOpen ? 'sidebar--open' : ''}`}
        aria-label={t('workspace')}
      >
        <div className="brand">
          <div className="brand__mark" aria-hidden="true">S</div>
          <div className="brand__copy">
            <strong>SARAFI</strong>
            <span>{t('brandDescriptor')}</span>
          </div>
          <button
            type="button"
            className="icon-button sidebar__close"
            onClick={closeMobileMenu}
            aria-label={t('close')}
          >
            <LuX aria-hidden="true" />
          </button>
        </div>

        <div className="sidebar__label">{t('managementSystem')}</div>
        <nav className="sidebar-nav" aria-label={t('workspace')}>
          {navigation.filter((item) => can(item.permission)).map(({ to, label, icon: Icon, end }) => (
            <NavLink
              key={to}
              to={to}
              end={end}
              onClick={closeMobileMenu}
              className={({ isActive }) => `nav-link ${isActive ? 'nav-link--active' : ''}`}
            >
              <Icon aria-hidden="true" />
              <span>{t(label)}</span>
            </NavLink>
          ))}
        </nav>

        <div className="sidebar__bottom">
          <div className="sidebar__public-site">
            <div className="sidebar__label">{t('publicWebsite')}</div>
            <a
              className="nav-link"
              href={import.meta.env.VITE_PUBLIC_SITE_URL || import.meta.env.VITE_BACKEND_ORIGIN || (import.meta.env.DEV ? 'http://127.0.0.1:8000' : window.location.origin)}
              target="_blank"
              rel="noopener noreferrer"
              onClick={closeMobileMenu}
            >
              <LuExternalLink aria-hidden="true" />
              <span>{t('visitWebsite')}</span>
            </a>
          </div>

          <div className="profile-popover popover-anchor">
            <button
              ref={profilePopover.triggerRef}
              type="button"
              className="profile-card"
              aria-expanded={profilePopover.isOpen}
              aria-controls="profile-popover"
              onClick={profilePopover.toggle}
            >
              <span className="avatar">{user?.name.slice(0, 1).toUpperCase()}</span>
              <span className="profile-card__copy">
                <strong>{user?.name}</strong>
                <small>{user?.roles.map((role) => t(role === 'admin' ? 'admin' : 'cashier')).join(', ')}</small>
              </span>
              <LuChevronDown className={profilePopover.isOpen ? 'rotate-icon' : ''} aria-hidden="true" />
            </button>
            {profilePopover.isOpen && (
              <div id="profile-popover" ref={profilePopover.panelRef} className="profile-menu" role="menu">
                <button type="button" className="signout-button" role="menuitem" onClick={handleLogout}>
                  <LuLogOut aria-hidden="true" />
                  {t('signOut')}
                </button>
              </div>
            )}
          </div>
        </div>
      </aside>

      <div className="workspace__body">
        <header className="topbar">
          <button
            type="button"
            ref={menuTriggerRef}
            className="icon-button topbar__menu"
            aria-label={t('openMenu')}
            aria-expanded={mobileOpen}
            aria-controls="workspace-sidebar"
            onClick={() => setMobileOpen(true)}
          >
            <LuMenu aria-hidden="true" />
          </button>

          <div className="breadcrumb" aria-label={t('pageLocation')}>
            <span>{t('workspace')}</span>
            <span className="breadcrumb__slash" aria-hidden="true">/</span>
            <strong>{t(pageKey)}</strong>
          </div>

          <div className="topbar__actions">
            <label className="sr-only" htmlFor="workspace-language">{t('language')}</label>
            <select
              id="workspace-language"
              className="locale-select"
              value={locale}
              onChange={(event) => setLocale(event.target.value)}
            >
              <option value="en">English</option>
              <option value="ps">پښتو</option>
              <option value="fa">دری</option>
            </select>
            <NotificationCenter />
            <span className="topbar__divider" aria-hidden="true" />
            <div className="topbar__user">
              <span className="avatar avatar--small">{user?.name.slice(0, 1).toUpperCase()}</span>
              <strong>{user?.name}</strong>
            </div>
          </div>
        </header>

        <main className="page-content"><Outlet /></main>
      </div>

      {mobileOpen && (
        <button
          type="button"
          className="sidebar-backdrop"
          onClick={closeMobileMenu}
          aria-label={t('close')}
        />
      )}
    </div>
  )
}
