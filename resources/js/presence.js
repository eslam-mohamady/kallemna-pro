export function initPresence(onChange) {
    const online = new Map();

    function emit() {
        onChange([...online.values()]);
    }

    window.Echo.join('presence-online')
        .here((users) => {
            online.clear();
            users.forEach((user) => online.set(user.id, user));
            emit();
        })
        .joining((user) => {
            online.set(user.id, user);
            emit();
        })
        .leaving((user) => {
            online.delete(user.id);
            emit();
        });

    return online;
}
