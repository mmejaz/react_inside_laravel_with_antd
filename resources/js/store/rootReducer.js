import { combineReducers } from "redux";
import userSlice from "./slices/userSlice";
import themeSlice from "./slices/themeSlice";
export default combineReducers({
    userSlice,
    themeSlice,
});
