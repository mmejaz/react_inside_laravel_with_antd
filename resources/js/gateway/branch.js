import api from "./api";

// The branch chosen in the top bar goes with every request, and Laravel answers
// for that branch only (App\Support\CurrentBranch). Without one it answers for
// all of the user's branches. This tab keeps its own; a new tab starts with the
// last one chosen.
const HEADER = "X-Branch-Id";
const STORAGE_KEY = "branch";

let current;

export function saveBranch(id) {
    current = id;
    if (id) api.defaults.headers.common[HEADER] = id;
    else delete api.defaults.headers.common[HEADER];

    try {
        if (id) localStorage.setItem(STORAGE_KEY, id);
        else localStorage.removeItem(STORAGE_KEY);
    } catch {
        // Storage can be blocked; the choice still works in this tab.
    }
}

function lastChosen() {
    try {
        return Number(localStorage.getItem(STORAGE_KEY)) || null;
    } catch {
        return null;
    }
}

// The branch to continue with, if the user still has it.
export function restoreBranch(branches) {
    const id = current === undefined ? lastChosen() : current;
    saveBranch(branches.length > 1 && branches.some((branch) => branch.id === id) ? id : null);
    return current;
}
