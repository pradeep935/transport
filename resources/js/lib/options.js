// Turns master rows ({ id, name }) into [value, label] pairs for a filter dropdown, with a first "all" choice.
export const choices = (rows, all, none = 0) => [[none, all], ...rows.map((row) => [row.id, row.name])];
