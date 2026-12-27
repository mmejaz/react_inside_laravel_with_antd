import { useDispatch, useSelector } from "react-redux";
import themeReducer from "../store/slices/themeSlice";
import { animateThemeChange } from "../utils/themeTransition";
import { isDarkMode } from "./useIsDark";

// Dispatches a theme action, animated only when it switches between light and dark.
export default function useChangeTheme() {
    const dispatch = useDispatch();
    const settings = useSelector((state) => state.themeSlice);

    return (action) => {
        const toDark = isDarkMode(themeReducer(settings, action).mode);
        if (toDark === isDarkMode(settings.mode)) {
            dispatch(action);
        } else {
            animateThemeChange(() => dispatch(action), toDark);
        }
    };
}
