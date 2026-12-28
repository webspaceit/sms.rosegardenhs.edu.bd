"""Minimal TCP forwarder for the Hikvision relay.

Listens on the WireGuard tunnel address (10.8.0.2) and forwards every
connection to the attendance terminal on the LAN. No admin rights needed:
binding a non-reserved port on a local address is allowed for any user,
and outbound connections are permitted by the Windows firewall by default.

Design notes:
  * One thread per accepted connection, half-close aware, so HTTP keep-alive
    and Digest retries (two requests per call) both work.
  * If the tunnel address is missing at start-up (WireGuard still coming up)
    the relay retries binding instead of dying.
  * A watchdog re-checks the listener every few seconds and rebinds if the
    socket has died, so the process self-heals without a supervisor.
  * SIGINT/SIGTERM are handled so the process exits cleanly when stopped.
"""
import signal
import socket
import sys
import threading
import time

LISTEN_HOST = "10.8.0.2"
LISTEN_PORT = 18080
TARGET_HOST = "192.168.10.101"
TARGET_PORT = 80
CONNECT_TIMEOUT = 3
IDLE_TIMEOUT = 120
BUFSIZE = 65536
BACKLOG = 64
WATCHDOG_INTERVAL = 10

_stop = threading.Event()
_port_in_use = False


def pump(src, dst):
    """Copy bytes one way; on EOF propagate a half-close so the peer can finish."""
    try:
        while not _stop.is_set():
            data = src.recv(BUFSIZE)
            if not data:
                break
            dst.sendall(data)
    except (OSError, socket.timeout):
        pass
    finally:
        try:
            dst.shutdown(socket.SHUT_WR)
        except OSError:
            pass


def close_both(*socks):
    for s in socks:
        try:
            s.close()
        except OSError:
            pass


def handle(client, addr):
    upstream = None
    try:
        client.settimeout(IDLE_TIMEOUT)
        upstream = socket.create_connection(
            (TARGET_HOST, TARGET_PORT), timeout=CONNECT_TIMEOUT
        )
        upstream.settimeout(IDLE_TIMEOUT)

        t1 = threading.Thread(target=pump, args=(client, upstream), daemon=True)
        t2 = threading.Thread(target=pump, args=(upstream, client), daemon=True)
        t1.start()
        t2.start()
        t1.join()
        t2.join()
    except OSError as exc:
        print(
            f"{time.strftime('%H:%M:%S')} {addr[0]} -> {TARGET_HOST}:{TARGET_PORT} failed: {exc}",
            flush=True,
        )
    finally:
        # Closing the client socket at once tells PHP the upstream is gone,
        # so a sync attempt fails in ~3 s instead of waiting out its 25 s
        # receive timeout when the terminal is offline.
        close_both(client, upstream)


def bind_server():
    """Bind the listener, retrying while the tunnel address is unavailable.

    On Windows SO_REUSEADDR lets a second socket bind the same port and only
    fails at listen() with WSAEACCES, which made a duplicate relay spin. Use
    SO_EXCLUSIVEADDRUSE instead so a second instance fails cleanly at bind().
    """
    while not _stop.is_set():
        srv = None
        try:
            srv = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
            if hasattr(socket, "SO_EXCLUSIVEADDRUSE"):
                srv.setsockopt(socket.SOL_SOCKET, socket.SO_EXCLUSIVEADDRUSE, 1)
            else:
                srv.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
            srv.bind((LISTEN_HOST, LISTEN_PORT))
            srv.listen(BACKLOG)
            srv.settimeout(2.0)
            return srv
        except OSError as exc:
            try:
                if srv is not None:
                    srv.close()
            except OSError:
                pass
            # 10048 = WSAEADDRINUSE (another relay already owns the port).
            # That is not something a retry loop can fix, so exit at once and
            # let the keeper decide what to do.
            if getattr(exc, "winerror", None) == 10048:
                global _port_in_use
                _port_in_use = True
                print(
                    f"{time.strftime('%H:%M:%S')} port {LISTEN_PORT} already in use; exiting",
                    flush=True,
                )
                return None
            print(
                f"{time.strftime('%H:%M:%S')} bind {LISTEN_HOST}:{LISTEN_PORT} failed ({exc}); retrying",
                flush=True,
            )
            _stop.wait(5)
    return None


def serve(srv):
    """Accept loop for one bound listener; returns when the socket dies."""
    while not _stop.is_set():
        try:
            client, addr = srv.accept()
        except socket.timeout:
            continue
        except OSError as exc:
            if _stop.is_set():
                break
            print(f"{time.strftime('%H:%M:%S')} accept error: {exc}", flush=True)
            return
        print(f"{time.strftime('%H:%M:%S')} connection from {addr[0]}:{addr[1]}", flush=True)
        threading.Thread(target=handle, args=(client, addr), daemon=True).start()


def watchdog(srv_holder):
    """Rebind the listener if it ever goes away."""
    while not _stop.is_set():
        _stop.wait(WATCHDOG_INTERVAL)
        if _stop.is_set():
            return
        srv = srv_holder.get("srv")
        alive = False
        if srv is not None:
            try:
                alive = srv.fileno() != -1
            except OSError:
                alive = False
        if not alive:
            print(f"{time.strftime('%H:%M:%S')} watchdog: listener lost; rebinding", flush=True)
            new_srv = bind_server()
            if new_srv is not None:
                srv_holder["srv"] = new_srv
                threading.Thread(target=serve, args=(new_srv,), daemon=True).start()


def main():
    def _shutdown(signum, _frame):
        print(f"{time.strftime('%H:%M:%S')} signal {signum}; stopping", flush=True)
        _stop.set()

    signal.signal(signal.SIGINT, _shutdown)
    signal.signal(signal.SIGTERM, _shutdown)

    srv = bind_server()
    if srv is None:
        # 5 = port already owned by another relay (keeper backs off 30 s);
        # 2 = anything else (keeper retries after 5 s).
        return 5 if _port_in_use else 2

    print(
        f"relay listening on {LISTEN_HOST}:{LISTEN_PORT} -> {TARGET_HOST}:{TARGET_PORT}",
        flush=True,
    )

    holder = {"srv": srv}
    threading.Thread(target=watchdog, args=(holder,), daemon=True).start()
    serve(holder["srv"])

    try:
        if holder["srv"] is not None:
            holder["srv"].close()
    except OSError:
        pass
    return 0


if __name__ == "__main__":
    sys.exit(main())
