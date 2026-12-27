import { menuPages } from "../config/navigation";
import { useUser } from "./useAuth";
import useCan from "./useCan";

// The menu's pages that the signed-in user may open, without the modules that
// the Module Lookups page has hidden in this portal.
export default function useMenuPages() {
    const can = useCan();
    const hidden = useUser()?.hidden_modules ?? [];
    return menuPages.filter(({ module, permission }) => can(permission) && !hidden.includes(module));
}
