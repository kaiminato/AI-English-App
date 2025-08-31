"use client";

import { Sidebar } from "flowbite-react";
import { HiChatBubbleLeftRight, HiPlusCircle, HiTrash } from "react-icons/hi2";
import { Link, router } from '@inertiajs/react';
import { useState, useEffect, useRef } from 'react';
import axios from 'axios';

export function SideMenu({ sidebarWidth = 256, handleMouseDown = () => {}, threads = [], onThreadTitleUpdate, currentThreadId }) {
    const [editingThreadId, setEditingThreadId] = useState(null);
    const [editingTitle, setEditingTitle] = useState('');
    const [localThreads, setLocalThreads] = useState(threads);
    const clickTimeout = useRef(null);
    const [hoveredThreadId, setHoveredThreadId] = useState(null);
    const menuScrollRef = useRef(null);
    const currentThreadRef = useRef(null);

    useEffect(() => {
        setLocalThreads(threads);
    }, [threads]);

    // Restore scroll position
    useEffect(() => {
        const savedScrollPosition = localStorage.getItem('sideMenuScrollTop');
        if (menuScrollRef.current && savedScrollPosition) {
            setTimeout(() => {
                menuScrollRef.current.scrollTop = parseInt(savedScrollPosition, 10);
                localStorage.removeItem('sideMenuScrollTop');
            }, 120);
        }
    }, [localThreads]);

    // Save scroll position when thread is clicked
    const handleThreadClick = (threadId, callback) => {
        if (menuScrollRef.current) {
            localStorage.setItem('sideMenuScrollTop', menuScrollRef.current.scrollTop);
        }
        if (callback) callback();
    };

    // Scroll selected thread to center of view
    useEffect(() => {
        if (currentThreadRef.current) {
            currentThreadRef.current.scrollIntoView({ block: 'center', behavior: 'auto' });
        }
    }, [currentThreadId, localThreads]);

    // Check if title is in default timestamp format
    const isDefaultTimestampTitle = (title) => {
        // Returns true if title matches timestamp format (e.g., 2025-07-03 09:39:15)
        return /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(title);
    };

    // Start editing thread title on double click
    const handleTitleDoubleClick = (thread) => {
        console.log('Double click:', thread);
        setEditingThreadId(thread.id);
        // Empty string for default timestamp titles, otherwise use current title
        setEditingTitle(isDefaultTimestampTitle(thread.title) ? '' : thread.title);
    };

    // Save edited thread title
    const handleTitleSave = async (threadId) => {
        if (!editingTitle.trim()) return;
        try {
            await axios.put(route('thread.update', { thread: threadId }), { title: editingTitle });
            const updatedThreads = localThreads.map(t => t.id === threadId ? { ...t, title: editingTitle } : t);
            setLocalThreads(updatedThreads);
            if (onThreadTitleUpdate) onThreadTitleUpdate(updatedThreads);
        } catch (e) {
            alert('Failed to update thread title');
        }
        setEditingThreadId(null);
        setEditingTitle('');
    };

    // Delete thread handler
    const handleDeleteThread = async (threadId) => {
        if (window.confirm('Are you sure you want to delete this thread? This action cannot be undone.')) {
            try {
                await axios.delete(route('thread.destroy', { thread: threadId }));
                setLocalThreads(localThreads.filter(t => t.id !== threadId));
            } catch (e) {
                alert('Failed to delete thread');
            }
        }
    };

    return (
        <div style={{ width: `${sidebarWidth}px` }} className="fixed top-0 left-0 h-screen bg-[#4A6D4D] z-10 flex flex-col">
            <div
                onMouseDown={handleMouseDown}
                className="absolute top-0 right-0 h-full w-2 cursor-ew-resize"
            />
            <div className="p-4 flex items-center text-white flex-shrink-0">
                <Link href={route('top')} className="flex items-center gap-2 focus:outline-none">
                    <img src="/favicon.png" alt="Logo" className="h-8 w-8 mr-3" />
                    <span className="font-bold text-xl">AI English Hub</span>
                </Link>
            </div>
            <div className="flex-1 min-h-0">
                <div className="h-full flex-1 overflow-y-auto" ref={menuScrollRef}>
                    <Sidebar aria-label="Side menu" className="w-full h-full bg-inherit flex-1" theme={{
                        root: {
                            base: "h-full flex-1",
                            inner: "h-full flex-1 overflow-y-auto overflow-x-hidden rounded bg-inherit px-3 py-0",
                        },
                        item: {
                            base: "flex items-center justify-center rounded-lg p-2 text-base font-normal text-white hover:bg-[#5a8a5d]",
                            icon: {
                                base: "h-6 w-6 flex-shrink-0 text-white transition duration-75 group-hover:text-white",
                            }
                        }
                    }}>
                        <Sidebar.Items className="h-full flex-1">
                            <Sidebar.ItemGroup>
                                <Sidebar.Item
                                    href={route('thread.store')}
                                    icon={() => (
                                        <span
                                            className="bg-[#4A6D4D] rounded-full p-1 flex items-center justify-center"
                                        >
                                            <HiPlusCircle className="h-6 w-6 text-white" />
                                        </span>
                                    )}
                                >
                                    新規スレッド作成
                                </Sidebar.Item>
                                {localThreads.map(thread => (
                                    editingThreadId === thread.id ? (
                                        <div key={thread.id} className="flex items-center gap-2 p-2 bg-[#5a8a5d] rounded-lg mb-1">
                                            <HiChatBubbleLeftRight className="h-6 w-6 text-white" />
                                            <input
                                                type="text"
                                                value={editingTitle}
                                                autoFocus
                                                onChange={e => setEditingTitle(e.target.value)}
                                                onBlur={() => handleTitleSave(thread.id)}
                                                onKeyDown={e => {
                                                    if (e.key === 'Enter') handleTitleSave(thread.id);
                                                    if (e.key === 'Escape') { setEditingThreadId(null); setEditingTitle(''); }
                                                }}
                                                className="w-full rounded px-2 py-1 text-black"
                                            />
                                        </div>
                                    ) : (
                                        <div
                                            key={thread.id}
                                            ref={currentThreadId === thread.id ? currentThreadRef : null}
                                            className={`flex items-center justify-between gap-2 p-2 rounded-lg mb-1 cursor-pointer ${
                                                currentThreadId === thread.id
                                                    ? 'bg-[#7fc97f]'
                                                    : hoveredThreadId === thread.id
                                                        ? 'bg-[#5a8a5d]'
                                                        : ''
                                            }`}
                                            onClick={e => {
                                                if (editingThreadId === thread.id) return;
                                                if (clickTimeout.current) clearTimeout(clickTimeout.current);
                                                handleThreadClick(thread.id, () => {
                                                    clickTimeout.current = setTimeout(() => {
                                                        router.visit(route('thread.show', { threadId: thread.id }));
                                                    }, 200);
                                                });
                                            }}
                                            onDoubleClick={e => {
                                                if (clickTimeout.current) clearTimeout(clickTimeout.current);
                                                e.stopPropagation();
                                                handleTitleDoubleClick(thread);
                                            }}
                                            onMouseEnter={() => setHoveredThreadId(thread.id)}
                                            onMouseLeave={() => setHoveredThreadId(null)}
                                        >
                                            <div className="flex items-center gap-2 min-w-0">
                                                <HiChatBubbleLeftRight className="h-6 w-6 text-white flex-shrink-0" />
                                                <span className="text-white truncate" style={{maxWidth: '120px'}}>{thread.title}</span>
                                            </div>
                                            {hoveredThreadId === thread.id ? (
                                                <button
                                                    className="p-0.5 rounded transition-colors duration-150 group flex items-center justify-center"
                                                    title="スレッド削除"
                                                    style={{marginLeft: '4px'}}
                                                    onClick={e => {
                                                        e.stopPropagation();
                                                        handleDeleteThread(thread.id);
                                                    }}
                                                >
                                                    <span className="group-hover:bg-red-600 rounded p-0.5 transition-colors duration-150 flex items-center justify-center">
                                                        <HiTrash className="h-5 w-5 text-white" />
                                                    </span>
                                                </button>
                                            ) : (
                                                // ゴミ箱アイコン用スペースを常に確保（透明アイコン）
                                                <span style={{width: '28px', height: '28px', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', marginLeft: '4px'}}>
                                                    <HiTrash className="h-5 w-5 text-transparent" />
                                                </span>
                                            )}
                                        </div>
                                    )
                                ))}
                            </Sidebar.ItemGroup>
                        </Sidebar.Items>
                    </Sidebar>
                </div>
            </div>
        </div>
    );
}
