import { defineStore } from 'pinia';
import { colibriAPI } from '@/kernel/services/api-client/native/index.js';

const useNotificationsStore = defineStore('mobile_notifications_store', {
    state: function() {
		return {
			isOpen: false,
			unreadCount: {
				formatted: 0,
				raw: 0
			},
			notifications: []
		}
	},
    actions: {
		openNotifications: function() {
			this.isOpen = true;
		},
		closeNotifications: function() {
			this.isOpen = false;
		},
		fetchNotifications: async function(type = 'all') {
			if (type === 'subscribe') {
				this.notifications = [
					{
						id: 'mock_sub_1',
						type: 'monetization.subscription',
						actor: {
							name: 'Emma Watson',
							verified: true,
							avatar_url: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=120'
						},
						message: 'subscribed to your Exclusive Fan Club',
						entity: { content: '' },
						date: { time_ago: '10 minutes ago', is_today: true }
					},
					{
						id: 'mock_sub_2',
						type: 'monetization.subscription',
						actor: {
							name: 'Marcus Rashford',
							verified: true,
							avatar_url: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=120'
						},
						message: 'renewed their VIP membership package',
						entity: { content: '' },
						date: { time_ago: '1 hour ago', is_today: true }
					},
					{
						id: 'mock_sub_3',
						type: 'monetization.subscription',
						actor: {
							name: 'Sophia Loren',
							verified: false,
							avatar_url: 'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=120'
						},
						message: 'joined your Fan Club feed',
						entity: { content: '' },
						date: { time_ago: 'Yesterday', is_yesterday: true }
					}
				];
				return;
			}
			if (type === 'unlock') {
				this.notifications = [
					{
						id: 'mock_unlock_1',
						type: 'monetization.post_unlock',
						actor: {
							name: 'Liam Neeson',
							verified: true,
							avatar_url: 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=120'
						},
						message: 'unlocked your premium video "Secret Behind the Scenes"',
						entity: { content: '' },
						date: { time_ago: '3 minutes ago', is_today: true }
					},
					{
						id: 'mock_unlock_2',
						type: 'monetization.post_unlock',
						actor: {
							name: 'Chloe Grace',
							verified: false,
							avatar_url: 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=120'
						},
						message: 'purchased unlock for locked photo set',
						entity: { content: '' },
						date: { time_ago: '2 hours ago', is_today: true }
					}
				];
				return;
			}
			await colibriAPI().notifications().getFrom(type).then((response) => {
				this.notifications = response.data.data;
			}).catch(() => {
				this.notifications = [];
			});
		},
		fetchUnreadCount: function() {
			colibriAPI().notifications().getFrom('unread/count').then((response) => {
				this.unreadCount = response.data.data;
			}).catch(() => {
				this.unreadCount = {
					formatted: 0,
					raw: 0
				};
			});
		},
		deleteNotification: function(notificationId) {
			colibriAPI().notifications().with({
				notification_id: notificationId
			}).delete('delete');

			this.notifications = this.notifications.filter((notification) => notification.id !== notificationId);
		},
		setUnreadNotificationsCount: function(unreadCount) {
			this.unreadCount = unreadCount;
		}
    }
});

export { useNotificationsStore };