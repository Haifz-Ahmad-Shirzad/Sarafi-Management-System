import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { LuBell, LuCheckCheck, LuInbox } from 'react-icons/lu'
import toast from 'react-hot-toast'
import { getApiError, managementApi } from '../api'
import { useLocale } from '../locale'
import { useDismissablePopover } from './useDismissablePopover'

export function NotificationCenter() {
  const { t, locale } = useLocale()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const popover = useDismissablePopover()
  const { data, isError } = useQuery({
    queryKey: ['dashboard'],
    queryFn: managementApi.dashboard,
  })
  const markAllRead = useMutation({
    mutationFn: managementApi.markAllNotificationsRead,
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success(t('notificationsRead'))
    },
    onError: (error) => toast.error(getApiError(error, t('error'))),
  })
  const notifications = data?.unreadNotifications ?? []
  const unreadCount = data?.unreadNotificationsCount ?? notifications.length
  const dateLocale = locale === 'ps' ? 'ps-AF' : locale === 'fa' ? 'fa-AF' : 'en'

  return (
    <div className="popover-anchor notification-center">
      <button
        ref={popover.triggerRef}
        type="button"
        className="icon-button notification-button"
        aria-label={`${t('notificationsTitle')}${unreadCount ? ` (${unreadCount})` : ''}`}
        aria-expanded={popover.isOpen}
        aria-controls="notification-popover"
        onClick={popover.toggle}
      >
        <LuBell aria-hidden="true" />
        {unreadCount > 0 && <span className="notification-count">{unreadCount > 9 ? '9+' : unreadCount}</span>}
      </button>

      {popover.isOpen && (
        <section
          ref={popover.panelRef}
          id="notification-popover"
          className="notification-popover"
          role="dialog"
          aria-label={t('notificationsTitle')}
        >
          <div className="notification-popover__heading">
            <div>
              <strong>{t('notificationsTitle')}</strong>
              <span>{unreadCount} {t('unread')}</span>
            </div>
            {notifications.length > 0 && (
              <button
                type="button"
                className="notification-mark-read"
                disabled={markAllRead.isPending}
                onClick={() => markAllRead.mutate()}
              >
                <LuCheckCheck aria-hidden="true" />
                {t('markAllRead')}
              </button>
            )}
          </div>

          {isError ? (
            <div className="notification-empty notification-empty--error" role="alert">
              <LuInbox aria-hidden="true" />
              <span>{t('notificationLoadError')}</span>
            </div>
          ) : notifications.length === 0 ? (
            <div className="notification-empty">
              <LuInbox aria-hidden="true" />
              <span>{t('noNotifications')}</span>
            </div>
          ) : (
            <ul className="notification-list">
              {notifications.map((notification) => (
                <li className="notification-item" key={notification.id}>
                  <span className="notification-item__icon"><LuBell aria-hidden="true" /></span>
                  <button
                    type="button"
                    className="notification-item__content"
                    onClick={() => {
                      const reference = notification.data?.message_data?.reference
                      if (reference) navigate(`/transactions?search=${encodeURIComponent(reference)}`)
                      popover.close()
                    }}
                  >
                    <strong>{t(notification.data?.title_key) || t('notificationsTitle')}</strong>
                    <span>{formatMessage(notification.data, t)}</span>
                    <time dateTime={notification.created_at}>
                      {new Date(notification.created_at).toLocaleString(dateLocale, { dateStyle: 'medium', timeStyle: 'short' })}
                    </time>
                  </button>
                </li>
              ))}
            </ul>
          )}
        </section>
      )}
    </div>
  )
}

function formatMessage(data, translate) {
  const template = translate(data?.message_key) || ''
  const values = data?.message_data ?? {}

  return template.replace(/:([a-zA-Z_]+)/g, (match, key) => {
    const value = values[key]
    return value === undefined || value === null ? match : String(value)
  })
}
