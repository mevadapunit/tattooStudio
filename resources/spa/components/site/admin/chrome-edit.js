export const newId = () => Math.random().toString(36).slice(2, 10);
export const moveItem = (list, i, d) => {
    const j = i + d;
    if (j < 0 || j >= list.length) return list;
    const next = list.slice();
    [next[i], next[j]] = [next[j], next[i]];
    return next;
};
