declare module 'vue-advanced-chat' {
    export function register(): void;

    export type StringNumber = string | number;

    export interface UserStatus {
        state: 'online' | 'offline';
        lastChanged: string;
    }

    export interface RoomUser {
        _id: string;
        username: string;
        avatar: string;
        status: UserStatus;
    }

    export interface LastMessage {
        content: string;
        senderId: string;
        username?: string;
        timestamp?: string;
        saved?: boolean;
        distributed?: boolean;
        seen?: boolean;
        new?: boolean;
    }

    export interface Room {
        roomId: string;
        roomName: string;
        avatar: string;
        users: RoomUser[];
        unreadCount?: number;
        index?: StringNumber | Date;
        lastMessage?: LastMessage;
        typingUsers?: string[];
    }

    export interface Message {
        _id: string;
        senderId: string;
        indexId?: StringNumber;
        content?: string;
        username?: string;
        avatar?: string;
        date?: string;
        timestamp?: string;
        system?: boolean;
        saved?: boolean;
        distributed?: boolean;
        seen?: boolean;
        deleted?: boolean;
        edited?: boolean;
        failure?: boolean;
        disableActions?: boolean;
        disableReactions?: boolean;
    }

    export interface CustomAction {
        name: string;
        title: string;
    }
}
