(function () {
'use strict';

var commonjsGlobal = typeof globalThis !== 'undefined' ? globalThis : typeof window !== 'undefined' ? window : typeof global !== 'undefined' ? global : typeof self !== 'undefined' ? self : {};

function createCommonjsModule(fn, module) {
	return module = { exports: {} }, fn(module, module.exports), module.exports;
}

var check = function (it) {
  return it && it.Math === Math && it;
};

// https://github.com/zloirock/core-js/issues/86#issuecomment-115759028
var globalThis_1 =
  // eslint-disable-next-line es/no-global-this -- safe
  check(typeof globalThis == 'object' && globalThis) ||
  check(typeof window == 'object' && window) ||
  // eslint-disable-next-line no-restricted-globals -- safe
  check(typeof self == 'object' && self) ||
  check(typeof commonjsGlobal == 'object' && commonjsGlobal) ||
  check(typeof commonjsGlobal == 'object' && commonjsGlobal) ||
  // eslint-disable-next-line no-new-func -- fallback
  (function () { return this; })() || Function('return this')();

var fails = function (exec) {
  try {
    return !!exec();
  } catch (error) {
    return true;
  }
};

// Detect IE8's incomplete defineProperty implementation
var descriptors = !fails(function () {
  // eslint-disable-next-line es/no-object-defineproperty -- required for testing
  return Object.defineProperty({}, 1, { get: function () { return 7; } })[1] !== 7;
});

var functionBindNative = !fails(function () {
  // eslint-disable-next-line es/no-function-prototype-bind -- safe
  var test = function () { /* empty */ }.bind();
  // eslint-disable-next-line no-prototype-builtins -- safe
  return typeof test != 'function' || test.hasOwnProperty('prototype');
});

var call = Function.prototype.call;
// eslint-disable-next-line es/no-function-prototype-bind -- safe
var functionCall = functionBindNative ? call.bind(call) : function () {
  return call.apply(call, arguments);
};

var $propertyIsEnumerable = {}.propertyIsEnumerable;
// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var getOwnPropertyDescriptor = Object.getOwnPropertyDescriptor;

// Nashorn ~ JDK8 bug
var NASHORN_BUG = getOwnPropertyDescriptor && !$propertyIsEnumerable.call({ 1: 2 }, 1);

// `Object.prototype.propertyIsEnumerable` method implementation
// https://tc39.es/ecma262/#sec-object.prototype.propertyisenumerable
var f = NASHORN_BUG ? function propertyIsEnumerable(V) {
  var descriptor = getOwnPropertyDescriptor(this, V);
  return !!descriptor && descriptor.enumerable;
} : $propertyIsEnumerable;

var objectPropertyIsEnumerable = {
	f: f
};

var createPropertyDescriptor = function (bitmap, value) {
  return {
    enumerable: !(bitmap & 1),
    configurable: !(bitmap & 2),
    writable: !(bitmap & 4),
    value: value
  };
};

var FunctionPrototype = Function.prototype;
var call$1 = FunctionPrototype.call;
// eslint-disable-next-line es/no-function-prototype-bind -- safe
var uncurryThisWithBind = functionBindNative && FunctionPrototype.bind.bind(call$1, call$1);

var functionUncurryThis = functionBindNative ? uncurryThisWithBind : function (fn) {
  return function () {
    return call$1.apply(fn, arguments);
  };
};

var toString = functionUncurryThis({}.toString);
var stringSlice = functionUncurryThis(''.slice);

var classofRaw = function (it) {
  return stringSlice(toString(it), 8, -1);
};

var $Object = Object;
var split = functionUncurryThis(''.split);

// fallback for non-array-like ES3 and non-enumerable old V8 strings
var indexedObject = fails(function () {
  // throws an error in rhino, see https://github.com/mozilla/rhino/issues/346
  // eslint-disable-next-line no-prototype-builtins -- safe
  return !$Object('z').propertyIsEnumerable(0);
}) ? function (it) {
  return classofRaw(it) === 'String' ? split(it, '') : $Object(it);
} : $Object;

// we can't use just `it == null` since of `document.all` special case
// https://tc39.es/ecma262/#sec-IsHTMLDDA-internal-slot-aec
var isNullOrUndefined = function (it) {
  return it === null || it === undefined;
};

var $TypeError = TypeError;

// `RequireObjectCoercible` abstract operation
// https://tc39.es/ecma262/#sec-requireobjectcoercible
var requireObjectCoercible = function (it) {
  if (isNullOrUndefined(it)) throw new $TypeError("Can't call method on " + it);
  return it;
};

// toObject with fallback for non-array-like ES3 strings



var toIndexedObject = function (it) {
  return indexedObject(requireObjectCoercible(it));
};

// https://tc39.es/ecma262/#sec-IsHTMLDDA-internal-slot
var documentAll = typeof document == 'object' && document.all;

// `IsCallable` abstract operation
// https://tc39.es/ecma262/#sec-iscallable
// eslint-disable-next-line unicorn/no-typeof-undefined -- required for testing
var isCallable = typeof documentAll == 'undefined' && documentAll !== undefined ? function (argument) {
  return typeof argument == 'function' || argument === documentAll;
} : function (argument) {
  return typeof argument == 'function';
};

var isObject = function (it) {
  return typeof it == 'object' ? it !== null : isCallable(it);
};

var aFunction = function (argument) {
  return isCallable(argument) ? argument : undefined;
};

var getBuiltIn = function (namespace, method) {
  return arguments.length < 2 ? aFunction(globalThis_1[namespace]) : globalThis_1[namespace] && globalThis_1[namespace][method];
};

var objectIsPrototypeOf = functionUncurryThis({}.isPrototypeOf);

var navigator = globalThis_1.navigator;
var userAgent = navigator && navigator.userAgent;

var environmentUserAgent = userAgent ? String(userAgent) : '';

var process = globalThis_1.process;
var Deno = globalThis_1.Deno;
var versions = process && process.versions || Deno && Deno.version;
var v8 = versions && versions.v8;
var match, version;

if (v8) {
  match = v8.split('.');
  // in old Chrome, versions of V8 isn't V8 = Chrome / 10
  // but their correct versions are not interesting for us
  version = match[0] > 0 && match[0] < 4 ? 1 : +(match[0] + match[1]);
}

// BrowserFS NodeJS `process` polyfill incorrectly set `.v8` to `0.0`
// so check `userAgent` even if `.v8` exists, but 0
if (!version && environmentUserAgent) {
  match = environmentUserAgent.match(/Edge\/(\d+)/);
  if (!match || match[1] >= 74) {
    match = environmentUserAgent.match(/Chrome\/(\d+)/);
    if (match) version = +match[1];
  }
}

var environmentV8Version = version;

/* eslint-disable es/no-symbol -- required for testing */




var $String = globalThis_1.String;

// eslint-disable-next-line es/no-object-getownpropertysymbols -- required for testing
var symbolConstructorDetection = !!Object.getOwnPropertySymbols && !fails(function () {
  var symbol = Symbol('symbol detection');
  // Chrome 38 Symbol has incorrect toString conversion
  // `get-own-property-symbols` polyfill symbols converted to object are not Symbol instances
  // nb: Do not call `String` directly to avoid this being optimized out to `symbol+''` which will,
  // of course, fail.
  return !$String(symbol) || !(Object(symbol) instanceof Symbol) ||
    // Chrome 38-40 symbols are not inherited from DOM collections prototypes to instances
    !Symbol.sham && environmentV8Version && environmentV8Version < 41;
});

/* eslint-disable es/no-symbol -- required for testing */


var useSymbolAsUid = symbolConstructorDetection &&
  !Symbol.sham &&
  typeof Symbol.iterator == 'symbol';

var $Object$1 = Object;

var isSymbol = useSymbolAsUid ? function (it) {
  return typeof it == 'symbol';
} : function (it) {
  var $Symbol = getBuiltIn('Symbol');
  return isCallable($Symbol) && objectIsPrototypeOf($Symbol.prototype, $Object$1(it));
};

var $String$1 = String;

var tryToString = function (argument) {
  try {
    return $String$1(argument);
  } catch (error) {
    return 'Object';
  }
};

var $TypeError$1 = TypeError;

// `Assert: IsCallable(argument) is true`
var aCallable = function (argument) {
  if (isCallable(argument)) return argument;
  throw new $TypeError$1(tryToString(argument) + ' is not a function');
};

// `GetMethod` abstract operation
// https://tc39.es/ecma262/#sec-getmethod
var getMethod = function (V, P) {
  var func = V[P];
  return isNullOrUndefined(func) ? undefined : aCallable(func);
};

var $TypeError$2 = TypeError;

// `OrdinaryToPrimitive` abstract operation
// https://tc39.es/ecma262/#sec-ordinarytoprimitive
var ordinaryToPrimitive = function (input, pref) {
  var fn, val;
  if (pref === 'string' && isCallable(fn = input.toString) && !isObject(val = functionCall(fn, input))) return val;
  if (isCallable(fn = input.valueOf) && !isObject(val = functionCall(fn, input))) return val;
  if (pref !== 'string' && isCallable(fn = input.toString) && !isObject(val = functionCall(fn, input))) return val;
  throw new $TypeError$2("Can't convert object to primitive value");
};

// eslint-disable-next-line es/no-object-defineproperty -- safe
var defineProperty = Object.defineProperty;

var defineGlobalProperty = function (key, value) {
  try {
    defineProperty(globalThis_1, key, { value: value, configurable: true, writable: true });
  } catch (error) {
    globalThis_1[key] = value;
  } return value;
};

var sharedStore = createCommonjsModule(function (module) {




var SHARED = '__core-js_shared__';
var store = module.exports = globalThis_1[SHARED] || defineGlobalProperty(SHARED, {});

(store.versions || (store.versions = [])).push({
  version: '3.50.0',
  mode:  'global',
  copyright: '© 2013–2025 Denis Pushkarev (zloirock.ru), 2025–2026 CoreJS Company (core-js.io). All rights reserved.',
  license: 'https://github.com/zloirock/core-js/blob/v3.50.0/LICENSE',
  source: 'https://github.com/zloirock/core-js'
});
});

// eslint-disable-next-line es/no-object-create -- safe
var create = Object.create || Object;

var shared = function (key, value) {
  return sharedStore[key] || (sharedStore[key] = value || create(null));
};

var $Object$2 = Object;

// `ToObject` abstract operation
// https://tc39.es/ecma262/#sec-toobject
var toObject = function (argument) {
  return $Object$2(requireObjectCoercible(argument));
};

var hasOwnProperty = functionUncurryThis({}.hasOwnProperty);

// `HasOwnProperty` abstract operation
// https://tc39.es/ecma262/#sec-hasownproperty
// eslint-disable-next-line es/no-object-hasown -- safe
var hasOwnProperty_1 = Object.hasOwn || function hasOwn(it, key) {
  return hasOwnProperty(toObject(it), key);
};

var id = 0;
var postfix = Math.random();
var toString$1 = functionUncurryThis(1.1.toString);

var uid = function (key) {
  return 'Symbol(' + (key === undefined ? '' : key) + ')_' + toString$1(++id + postfix, 36);
};

var Symbol$1 = globalThis_1.Symbol;
var WellKnownSymbolsStore = shared('wks');
var createWellKnownSymbol = useSymbolAsUid ? Symbol$1['for'] || Symbol$1 : Symbol$1 && Symbol$1.withoutSetter || uid;

var wellKnownSymbol = function (name) {
  if (!hasOwnProperty_1(WellKnownSymbolsStore, name)) {
    WellKnownSymbolsStore[name] = symbolConstructorDetection && hasOwnProperty_1(Symbol$1, name)
      ? Symbol$1[name]
      : createWellKnownSymbol('Symbol.' + name);
  } return WellKnownSymbolsStore[name];
};

var $TypeError$3 = TypeError;
var TO_PRIMITIVE = wellKnownSymbol('toPrimitive');

// `ToPrimitive` abstract operation
// https://tc39.es/ecma262/#sec-toprimitive
var toPrimitive = function (input, pref) {
  if (!isObject(input) || isSymbol(input)) return input;
  var exoticToPrim = getMethod(input, TO_PRIMITIVE);
  var result;
  if (exoticToPrim) {
    if (pref === undefined) pref = 'default';
    result = functionCall(exoticToPrim, input, pref);
    if (!isObject(result) || isSymbol(result)) return result;
    throw new $TypeError$3("Can't convert object to primitive value");
  }
  if (pref === undefined) pref = 'number';
  return ordinaryToPrimitive(input, pref);
};

// `ToPropertyKey` abstract operation
// https://tc39.es/ecma262/#sec-topropertykey
var toPropertyKey = function (argument) {
  var key = toPrimitive(argument, 'string');
  return isSymbol(key) ? key : key + '';
};

var document$1 = globalThis_1.document;
// typeof document.createElement is 'object' in old IE
var EXISTS = isObject(document$1) && isObject(document$1.createElement);

var documentCreateElement = function (it) {
  return EXISTS ? document$1.createElement(it) : {};
};

// Thanks to IE8 for its funny defineProperty
var ie8DomDefine = !descriptors && !fails(function () {
  // eslint-disable-next-line es/no-object-defineproperty -- required for testing
  return Object.defineProperty(documentCreateElement('div'), 'a', {
    get: function () { return 7; }
  }).a !== 7;
});

// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var $getOwnPropertyDescriptor = Object.getOwnPropertyDescriptor;

// `Object.getOwnPropertyDescriptor` method
// https://tc39.es/ecma262/#sec-object.getownpropertydescriptor
var f$1 = descriptors ? $getOwnPropertyDescriptor : function getOwnPropertyDescriptor(O, P) {
  O = toIndexedObject(O);
  P = toPropertyKey(P);
  if (ie8DomDefine) try {
    return $getOwnPropertyDescriptor(O, P);
  } catch (error) { /* empty */ }
  if (hasOwnProperty_1(O, P)) return createPropertyDescriptor(!functionCall(objectPropertyIsEnumerable.f, O, P), O[P]);
};

var objectGetOwnPropertyDescriptor = {
	f: f$1
};

// V8 ~ Chrome 36-
// https://bugs.chromium.org/p/v8/issues/detail?id=3334
var v8PrototypeDefineBug = descriptors && fails(function () {
  // eslint-disable-next-line es/no-object-defineproperty -- required for testing
  return Object.defineProperty(function () { /* empty */ }, 'prototype', {
    value: 42,
    writable: false
  }).prototype !== 42;
});

var $String$2 = String;
var $TypeError$4 = TypeError;

// `Assert: Type(argument) is Object`
var anObject = function (argument) {
  if (isObject(argument)) return argument;
  throw new $TypeError$4($String$2(argument) + ' is not an object');
};

var $TypeError$5 = TypeError;
// eslint-disable-next-line es/no-object-defineproperty -- safe
var $defineProperty = Object.defineProperty;
// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var $getOwnPropertyDescriptor$1 = Object.getOwnPropertyDescriptor;
var ENUMERABLE = 'enumerable';
var CONFIGURABLE = 'configurable';
var WRITABLE = 'writable';

// `Object.defineProperty` method
// https://tc39.es/ecma262/#sec-object.defineproperty
var f$2 = descriptors ? v8PrototypeDefineBug ? function defineProperty(O, P, Attributes) {
  anObject(O);
  P = toPropertyKey(P);
  anObject(Attributes);
  if (typeof O === 'function' && P === 'prototype' && 'value' in Attributes && WRITABLE in Attributes && !Attributes[WRITABLE]) {
    var current = $getOwnPropertyDescriptor$1(O, P);
    if (current && current[WRITABLE]) {
      O[P] = Attributes.value;
      Attributes = {
        configurable: CONFIGURABLE in Attributes ? Attributes[CONFIGURABLE] : current[CONFIGURABLE],
        enumerable: ENUMERABLE in Attributes ? Attributes[ENUMERABLE] : current[ENUMERABLE],
        writable: false
      };
    }
  } return $defineProperty(O, P, Attributes);
} : $defineProperty : function defineProperty(O, P, Attributes) {
  anObject(O);
  P = toPropertyKey(P);
  anObject(Attributes);
  if (ie8DomDefine) try {
    return $defineProperty(O, P, Attributes);
  } catch (error) { /* empty */ }
  if ('get' in Attributes || 'set' in Attributes) throw new $TypeError$5('Accessors not supported');
  if ('value' in Attributes) O[P] = Attributes.value;
  return O;
};

var objectDefineProperty = {
	f: f$2
};

var createNonEnumerableProperty = descriptors ? function (object, key, value) {
  return objectDefineProperty.f(object, key, createPropertyDescriptor(1, value));
} : function (object, key, value) {
  object[key] = value;
  return object;
};

var FunctionPrototype$1 = Function.prototype;
// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var getDescriptor = descriptors && Object.getOwnPropertyDescriptor;

var EXISTS$1 = hasOwnProperty_1(FunctionPrototype$1, 'name');
// additional protection from minified / mangled / dropped function names
var PROPER = EXISTS$1 && function something() { /* empty */ }.name === 'something';
var CONFIGURABLE$1 = EXISTS$1 && (!descriptors || (descriptors && getDescriptor(FunctionPrototype$1, 'name').configurable));

var functionName = {
  EXISTS: EXISTS$1,
  PROPER: PROPER,
  CONFIGURABLE: CONFIGURABLE$1
};

var functionToString = functionUncurryThis(Function.toString);

// this helper broken in `core-js@3.4.1-3.4.4`, so we can't use `shared` helper
if (!isCallable(sharedStore.inspectSource)) {
  sharedStore.inspectSource = function (it) {
    return functionToString(it);
  };
}

var inspectSource = sharedStore.inspectSource;

var WeakMap = globalThis_1.WeakMap;

var weakMapBasicDetection = isCallable(WeakMap) && /native code/.test(String(WeakMap));

var keys = shared('keys');

var sharedKey = function (key) {
  return keys[key] || (keys[key] = uid(key));
};

var hiddenKeys = {};

var OBJECT_ALREADY_INITIALIZED = 'Object already initialized';
var TypeError$1 = globalThis_1.TypeError;
var WeakMap$1 = globalThis_1.WeakMap;
var set, get, has;

var enforce = function (it) {
  return has(it) ? get(it) : set(it, {});
};

var getterFor = function (TYPE) {
  return function (it) {
    var state;
    if (!isObject(it) || (state = get(it)).type !== TYPE) {
      throw new TypeError$1('Incompatible receiver, ' + TYPE + ' required');
    } return state;
  };
};

if (weakMapBasicDetection || sharedStore.state) {
  var store = sharedStore.state || (sharedStore.state = new WeakMap$1());
  /* eslint-disable no-self-assign -- prototype methods protection */
  store.get = store.get;
  store.has = store.has;
  store.set = store.set;
  /* eslint-enable no-self-assign -- prototype methods protection */
  set = function (it, metadata) {
    if (store.has(it)) throw new TypeError$1(OBJECT_ALREADY_INITIALIZED);
    metadata.facade = it;
    store.set(it, metadata);
    return metadata;
  };
  get = function (it) {
    return store.get(it) || {};
  };
  has = function (it) {
    return store.has(it);
  };
} else {
  var STATE = sharedKey('state');
  hiddenKeys[STATE] = true;
  set = function (it, metadata) {
    if (hasOwnProperty_1(it, STATE)) throw new TypeError$1(OBJECT_ALREADY_INITIALIZED);
    metadata.facade = it;
    createNonEnumerableProperty(it, STATE, metadata);
    return metadata;
  };
  get = function (it) {
    return hasOwnProperty_1(it, STATE) ? it[STATE] : {};
  };
  has = function (it) {
    return hasOwnProperty_1(it, STATE);
  };
}

var internalState = {
  set: set,
  get: get,
  has: has,
  enforce: enforce,
  getterFor: getterFor
};

var makeBuiltIn_1 = createCommonjsModule(function (module) {





var CONFIGURABLE_FUNCTION_NAME = functionName.CONFIGURABLE;



var enforceInternalState = internalState.enforce;
var getInternalState = internalState.get;
var $String = String;
// eslint-disable-next-line es/no-object-defineproperty -- safe
var defineProperty = Object.defineProperty;
var stringSlice = functionUncurryThis(''.slice);
var replace = functionUncurryThis(''.replace);
var join = functionUncurryThis([].join);

var CONFIGURABLE_LENGTH = descriptors && !fails(function () {
  return defineProperty(function () { /* empty */ }, 'length', { value: 8 }).length !== 8;
});

var TEMPLATE = String(String).split('String');

var makeBuiltIn = module.exports = function (value, name, options) {
  if (stringSlice($String(name), 0, 7) === 'Symbol(') {
    name = '[' + replace($String(name), /^Symbol\(([^)]*)\).*$/, '$1') + ']';
  }
  if (options && options.getter) name = 'get ' + name;
  if (options && options.setter) name = 'set ' + name;
  if (!hasOwnProperty_1(value, 'name') || (CONFIGURABLE_FUNCTION_NAME && value.name !== name)) {
    if (descriptors) defineProperty(value, 'name', { value: name, configurable: true });
    else value.name = name;
  }
  if (CONFIGURABLE_LENGTH && options && hasOwnProperty_1(options, 'arity') && value.length !== options.arity) {
    defineProperty(value, 'length', { value: options.arity });
  }
  try {
    if (options && hasOwnProperty_1(options, 'constructor') && options.constructor) {
      if (descriptors) defineProperty(value, 'prototype', { writable: false });
    // in V8 ~ Chrome 53, prototypes of some methods, like `Array.prototype.values`, are non-writable
    } else if (value.prototype) value.prototype = undefined;
  } catch (error) { /* empty */ }
  var state = enforceInternalState(value);
  if (!hasOwnProperty_1(state, 'source')) {
    state.source = join(TEMPLATE, typeof name == 'string' ? name : '');
  } return value;
};

// add fake Function#toString for correct work wrapped methods / constructors with methods like LoDash isNative
// eslint-disable-next-line no-extend-native -- required
Function.prototype.toString = makeBuiltIn(function toString() {
  return isCallable(this) && getInternalState(this).source || inspectSource(this);
}, 'toString');
});

var defineBuiltIn = function (O, key, value, options) {
  if (!options) options = {};
  var simple = options.enumerable;
  var name = options.name !== undefined ? options.name : key;
  if (isCallable(value)) makeBuiltIn_1(value, name, options);
  if (options.global) {
    if (simple) O[key] = value;
    else defineGlobalProperty(key, value);
  } else {
    try {
      if (!options.unsafe) delete O[key];
      else if (O[key]) simple = true;
    } catch (error) { /* empty */ }
    if (simple) O[key] = value;
    else objectDefineProperty.f(O, key, {
      value: value,
      enumerable: false,
      configurable: !options.nonConfigurable,
      writable: !options.nonWritable
    });
  } return O;
};

var ceil = Math.ceil;
var floor = Math.floor;

// `Math.trunc` method
// https://tc39.es/ecma262/#sec-math.trunc
// eslint-disable-next-line es/no-math-trunc -- safe
var mathTrunc = Math.trunc || function trunc(x) {
  var n = +x;
  return (n > 0 ? floor : ceil)(n);
};

// `ToIntegerOrInfinity` abstract operation
// https://tc39.es/ecma262/#sec-tointegerorinfinity
var toIntegerOrInfinity = function (argument) {
  var number = +argument;
  // eslint-disable-next-line no-self-compare -- NaN check
  return number !== number || number === 0 ? 0 : mathTrunc(number);
};

var max = Math.max;
var min = Math.min;

// Helper for a popular repeating case of the spec:
// Let integer be ? ToInteger(index).
// If integer < 0, let result be max((length + integer), 0); else let result be min(integer, length).
var toAbsoluteIndex = function (index, length) {
  var integer = toIntegerOrInfinity(index);
  return integer < 0 ? max(integer + length, 0) : min(integer, length);
};

var min$1 = Math.min;

// `ToLength` abstract operation
// https://tc39.es/ecma262/#sec-tolength
var toLength = function (argument) {
  var len = toIntegerOrInfinity(argument);
  return len > 0 ? min$1(len, 0x1FFFFFFFFFFFFF) : 0; // 2 ** 53 - 1 == 9007199254740991
};

// `LengthOfArrayLike` abstract operation
// https://tc39.es/ecma262/#sec-lengthofarraylike
var lengthOfArrayLike = function (obj) {
  return toLength(obj.length);
};

// `Array.prototype.{ indexOf, includes }` methods implementation
var createMethod = function (IS_INCLUDES) {
  return function ($this, el, fromIndex) {
    var O = toIndexedObject($this);
    var length = lengthOfArrayLike(O);
    if (length === 0) return !IS_INCLUDES && -1;
    var index = toAbsoluteIndex(fromIndex, length);
    var value;
    // Array#includes uses SameValueZero equality algorithm
    // eslint-disable-next-line no-self-compare -- NaN check
    if (IS_INCLUDES && el !== el) while (length > index) {
      value = O[index++];
      // eslint-disable-next-line no-self-compare -- NaN check
      if (value !== value) return true;
    // Array#indexOf ignores holes, Array#includes - not
    } else for (;length > index; index++) {
      if ((IS_INCLUDES || index in O) && O[index] === el) return IS_INCLUDES || index || 0;
    } return !IS_INCLUDES && -1;
  };
};

var arrayIncludes = {
  // `Array.prototype.includes` method
  // https://tc39.es/ecma262/#sec-array.prototype.includes
  includes: createMethod(true),
  // `Array.prototype.indexOf` method
  // https://tc39.es/ecma262/#sec-array.prototype.indexof
  indexOf: createMethod(false)
};

var indexOf = arrayIncludes.indexOf;


var push = functionUncurryThis([].push);

var objectKeysInternal = function (object, names) {
  var O = toIndexedObject(object);
  var i = 0;
  var result = [];
  var key;
  for (key in O) !hasOwnProperty_1(hiddenKeys, key) && hasOwnProperty_1(O, key) && push(result, key);
  // Don't enum bug & hidden keys
  while (names.length > i) if (hasOwnProperty_1(O, key = names[i++])) {
    ~indexOf(result, key) || push(result, key);
  }
  return result;
};

// IE8- don't enum bug keys
var enumBugKeys = [
  'constructor',
  'hasOwnProperty',
  'isPrototypeOf',
  'propertyIsEnumerable',
  'toLocaleString',
  'toString',
  'valueOf'
];

var hiddenKeys$1 = enumBugKeys.concat('length', 'prototype');

// `Object.getOwnPropertyNames` method
// https://tc39.es/ecma262/#sec-object.getownpropertynames
// eslint-disable-next-line es/no-object-getownpropertynames -- safe
var f$3 = Object.getOwnPropertyNames || function getOwnPropertyNames(O) {
  return objectKeysInternal(O, hiddenKeys$1);
};

var objectGetOwnPropertyNames = {
	f: f$3
};

// eslint-disable-next-line es/no-object-getownpropertysymbols -- safe
var f$4 = Object.getOwnPropertySymbols;

var objectGetOwnPropertySymbols = {
	f: f$4
};

var concat = functionUncurryThis([].concat);

// all object keys, includes non-enumerable and symbols
var ownKeys = getBuiltIn('Reflect', 'ownKeys') || function ownKeys(it) {
  var keys = objectGetOwnPropertyNames.f(anObject(it));
  var getOwnPropertySymbols = objectGetOwnPropertySymbols.f;
  return getOwnPropertySymbols ? concat(keys, getOwnPropertySymbols(it)) : keys;
};

var copyConstructorProperties = function (target, source, exceptions) {
  var keys = ownKeys(source);
  var defineProperty = objectDefineProperty.f;
  var getOwnPropertyDescriptor = objectGetOwnPropertyDescriptor.f;
  for (var i = 0; i < keys.length; i++) {
    var key = keys[i];
    if (!hasOwnProperty_1(target, key) && !(exceptions && hasOwnProperty_1(exceptions, key))) {
      defineProperty(target, key, getOwnPropertyDescriptor(source, key));
    }
  }
};

var replacement = /#|\.prototype\./;

var isForced = function (feature, detection) {
  var value = data[normalize(feature)];
  return value === POLYFILL ? true
    : value === NATIVE ? false
    : isCallable(detection) ? fails(detection)
    : !!detection;
};

var normalize = isForced.normalize = function (string) {
  return String(string).replace(replacement, '.').toLowerCase();
};

var data = isForced.data = {};
var NATIVE = isForced.NATIVE = 'N';
var POLYFILL = isForced.POLYFILL = 'P';

var isForced_1 = isForced;

var getOwnPropertyDescriptor$1 = objectGetOwnPropertyDescriptor.f;






/*
  options.target         - name of the target object
  options.global         - target is the global object
  options.stat           - export as static methods of target
  options.proto          - export as prototype methods of target
  options.real           - real prototype method for the `pure` version
  options.forced         - export even if the native feature is available
  options.bind           - bind methods to the target, required for the `pure` version
  options.wrap           - wrap constructors to preventing global pollution, required for the `pure` version
  options.unsafe         - use the simple assignment of property instead of delete + defineProperty
  options.sham           - add a flag to not completely full polyfills
  options.enumerable     - export as enumerable property
  options.dontCallGetSet - prevent calling a getter on target
  options.name           - the .name of the function if it does not match the key
*/
var _export = function (options, source) {
  var TARGET = options.target;
  var GLOBAL = options.global;
  var STATIC = options.stat;
  var FORCED, target, key, targetProperty, sourceProperty, descriptor;
  if (GLOBAL) {
    target = globalThis_1;
  } else if (STATIC) {
    target = globalThis_1[TARGET] || defineGlobalProperty(TARGET, {});
  } else {
    target = globalThis_1[TARGET] && globalThis_1[TARGET].prototype;
  }
  if (target) for (key in source) {
    sourceProperty = source[key];
    if (options.dontCallGetSet) {
      descriptor = getOwnPropertyDescriptor$1(target, key);
      targetProperty = descriptor && descriptor.value;
    } else targetProperty = target[key];
    FORCED = isForced_1(GLOBAL ? key : TARGET + (STATIC ? '.' : '#') + key, options.forced);
    // contained in target
    if (!FORCED && targetProperty !== undefined) {
      if (typeof sourceProperty == typeof targetProperty) continue;
      copyConstructorProperties(sourceProperty, targetProperty);
    }
    // add a flag to not completely full polyfills
    if (options.sham || (targetProperty && targetProperty.sham)) {
      createNonEnumerableProperty(sourceProperty, 'sham', true);
    }
    defineBuiltIn(target, key, sourceProperty, options);
  }
};

var TO_STRING_TAG = wellKnownSymbol('toStringTag');
var test = {};
// eslint-disable-next-line unicorn/no-immediate-mutation -- ES3 syntax limitation
test[TO_STRING_TAG] = 'z';

var toStringTagSupport = String(test) === '[object z]';

var TO_STRING_TAG$1 = wellKnownSymbol('toStringTag');
var $Object$3 = Object;

// ES3 wrong here
var CORRECT_ARGUMENTS = classofRaw(function () { return arguments; }()) === 'Arguments';

// fallback for IE11 Script Access Denied error
var tryGet = function (it, key) {
  try {
    return it[key];
  } catch (error) { /* empty */ }
};

// getting tag from ES6+ `Object.prototype.toString`
var classof = toStringTagSupport ? classofRaw : function (it) {
  var O, tag, result;
  return it === undefined ? 'Undefined' : it === null ? 'Null'
    // @@toStringTag case
    : typeof (tag = tryGet(O = $Object$3(it), TO_STRING_TAG$1)) == 'string' ? tag
    // builtinTag case
    : CORRECT_ARGUMENTS ? classofRaw(O)
    // ES3 arguments fallback
    : (result = classofRaw(O)) === 'Object' && isCallable(O.callee) ? 'Arguments' : result;
};

var $String$3 = String;

var toString_1 = function (argument) {
  if (classof(argument) === 'Symbol') throw new TypeError('Cannot convert a Symbol value to a string');
  return $String$3(argument);
};

// `Object.keys` method
// https://tc39.es/ecma262/#sec-object.keys
// eslint-disable-next-line es/no-object-keys -- safe
var objectKeys = Object.keys || function keys(O) {
  return objectKeysInternal(O, enumBugKeys);
};

// `Object.defineProperties` method
// https://tc39.es/ecma262/#sec-object.defineproperties
// eslint-disable-next-line es/no-object-defineproperties -- safe
var f$5 = descriptors && !v8PrototypeDefineBug ? Object.defineProperties : function defineProperties(O, Properties) {
  anObject(O);
  var props = toIndexedObject(Properties);
  var keys = objectKeys(Properties);
  var length = keys.length;
  var index = 0;
  var key;
  while (length > index) objectDefineProperty.f(O, key = keys[index++], props[key]);
  return O;
};

var objectDefineProperties = {
	f: f$5
};

var html = getBuiltIn('document', 'documentElement');

/* global ActiveXObject -- old IE, WSH */








var GT = '>';
var LT = '<';
var PROTOTYPE = 'prototype';
var SCRIPT = 'script';
var IE_PROTO = sharedKey('IE_PROTO');

var EmptyConstructor = function () { /* empty */ };

var scriptTag = function (content) {
  return LT + SCRIPT + GT + content + LT + '/' + SCRIPT + GT;
};

// Create object with fake `null` prototype: use ActiveX Object with cleared prototype
var NullProtoObjectViaActiveX = function (activeXDocument) {
  activeXDocument.write(scriptTag(''));
  activeXDocument.close();
  var temp = activeXDocument.parentWindow.Object;
  // eslint-disable-next-line no-useless-assignment -- avoid memory leak
  activeXDocument = null;
  return temp;
};

// Create object with fake `null` prototype: use iframe Object with cleared prototype
var NullProtoObjectViaIFrame = function () {
  // Thrash, waste and sodomy: IE GC bug
  var iframe = documentCreateElement('iframe');
  var JS = 'java' + SCRIPT + ':';
  var iframeDocument;
  iframe.style.display = 'none';
  html.appendChild(iframe);
  // https://github.com/zloirock/core-js/issues/475
  iframe.src = String(JS);
  iframeDocument = iframe.contentWindow.document;
  iframeDocument.open();
  iframeDocument.write(scriptTag('document.F=Object'));
  iframeDocument.close();
  return iframeDocument.F;
};

// Check for document.domain and active x support
// No need to use active x approach when document.domain is not set
// see https://github.com/es-shims/es5-shim/issues/150
// variation of https://github.com/kitcambridge/es5-shim/commit/4f738ac066346
// avoid IE GC bug
var activeXDocument;
var NullProtoObject = function () {
  try {
    activeXDocument = new ActiveXObject('htmlfile');
  } catch (error) { /* ignore */ }
  NullProtoObject = typeof document != 'undefined'
    ? document.domain && activeXDocument
      ? NullProtoObjectViaActiveX(activeXDocument) // old IE
      : NullProtoObjectViaIFrame()
    : NullProtoObjectViaActiveX(activeXDocument); // WSH
  var length = enumBugKeys.length;
  while (length--) delete NullProtoObject[PROTOTYPE][enumBugKeys[length]];
  return NullProtoObject();
};

hiddenKeys[IE_PROTO] = true;

// `Object.create` method
// https://tc39.es/ecma262/#sec-object.create
// eslint-disable-next-line es/no-object-create -- safe
var objectCreate = Object.create || function create(O, Properties) {
  var result;
  if (O !== null) {
    EmptyConstructor[PROTOTYPE] = anObject(O);
    result = new EmptyConstructor();
    EmptyConstructor[PROTOTYPE] = null;
    // add "__proto__" for Object.getPrototypeOf polyfill
    result[IE_PROTO] = O;
  } else result = NullProtoObject();
  return Properties === undefined ? result : objectDefineProperties.f(result, Properties);
};

var arraySlice = functionUncurryThis([].slice);

/* eslint-disable es/no-object-getownpropertynames -- safe */


var $getOwnPropertyNames = objectGetOwnPropertyNames.f;


var windowNames = typeof window == 'object' && window && Object.getOwnPropertyNames
  ? Object.getOwnPropertyNames(window) : [];

var getWindowNames = function (it) {
  try {
    return $getOwnPropertyNames(it);
  } catch (error) {
    return arraySlice(windowNames);
  }
};

// fallback for IE11 buggy Object.getOwnPropertyNames with iframe and window
var f$6 = function getOwnPropertyNames(it) {
  return windowNames && classofRaw(it) === 'Window'
    ? getWindowNames(it)
    : $getOwnPropertyNames(toIndexedObject(it));
};

var objectGetOwnPropertyNamesExternal = {
	f: f$6
};

var defineBuiltInAccessor = function (target, name, descriptor) {
  if (descriptor.get) makeBuiltIn_1(descriptor.get, name, { getter: true });
  if (descriptor.set) makeBuiltIn_1(descriptor.set, name, { setter: true });
  return objectDefineProperty.f(target, name, descriptor);
};

var f$7 = wellKnownSymbol;

var wellKnownSymbolWrapped = {
	f: f$7
};

var path = globalThis_1;

var defineProperty$1 = objectDefineProperty.f;

var wellKnownSymbolDefine = function (NAME) {
  var Symbol = path.Symbol || (path.Symbol = {});
  if (!hasOwnProperty_1(Symbol, NAME)) defineProperty$1(Symbol, NAME, {
    value: wellKnownSymbolWrapped.f(NAME)
  });
};

var symbolDefineToPrimitive = function () {
  var Symbol = getBuiltIn('Symbol');
  var SymbolPrototype = Symbol && Symbol.prototype;
  var valueOf = SymbolPrototype && SymbolPrototype.valueOf;
  var TO_PRIMITIVE = wellKnownSymbol('toPrimitive');

  if (SymbolPrototype && !SymbolPrototype[TO_PRIMITIVE]) {
    // `Symbol.prototype[@@toPrimitive]` method
    // https://tc39.es/ecma262/#sec-symbol.prototype-@@toprimitive
    // eslint-disable-next-line no-unused-vars -- required for .length
    defineBuiltIn(SymbolPrototype, TO_PRIMITIVE, function (hint) {
      return functionCall(valueOf, this);
    }, { arity: 1 });
  }
};

var defineProperty$2 = objectDefineProperty.f;



var TO_STRING_TAG$2 = wellKnownSymbol('toStringTag');

var setToStringTag = function (target, TAG, STATIC) {
  if (target && !STATIC) target = target.prototype;
  if (target && !hasOwnProperty_1(target, TO_STRING_TAG$2)) {
    defineProperty$2(target, TO_STRING_TAG$2, { configurable: true, value: TAG });
  }
};

var functionUncurryThisClause = function (fn) {
  // Nashorn bug:
  //   https://github.com/zloirock/core-js/issues/1128
  //   https://github.com/zloirock/core-js/issues/1130
  if (classofRaw(fn) === 'Function') return functionUncurryThis(fn);
};

var bind = functionUncurryThisClause(functionUncurryThisClause.bind);

// optional / simple context binding
var functionBindContext = function (fn, that) {
  aCallable(fn);
  return that === undefined ? fn : functionBindNative ? bind(fn, that) : function (/* ...args */) {
    return fn.apply(that, arguments);
  };
};

// `IsArray` abstract operation
// https://tc39.es/ecma262/#sec-isarray
// eslint-disable-next-line es/no-array-isarray -- safe
var isArray = Array.isArray || function isArray(argument) {
  return classofRaw(argument) === 'Array';
};

var noop = function () { /* empty */ };
var construct = getBuiltIn('Reflect', 'construct');
var constructorRegExp = /^\s*(?:class|function)\b/;
var exec = functionUncurryThis(constructorRegExp.exec);
var INCORRECT_TO_STRING = !constructorRegExp.test(noop);

var isConstructorModern = function isConstructor(argument) {
  if (!isCallable(argument)) return false;
  try {
    construct(noop, [], argument);
    return true;
  } catch (error) {
    return false;
  }
};

var isConstructorLegacy = function isConstructor(argument) {
  if (!isCallable(argument)) return false;
  switch (classof(argument)) {
    case 'AsyncFunction':
    case 'GeneratorFunction':
    case 'AsyncGeneratorFunction': return false;
  }
  try {
    // we can't check .prototype since constructors produced by .bind haven't it
    // `Function#toString` throws on some built-it function in some legacy engines
    // (for example, `DOMQuad` and similar in FF41-)
    return INCORRECT_TO_STRING || !!exec(constructorRegExp, inspectSource(argument));
  } catch (error) {
    return true;
  }
};

isConstructorLegacy.sham = true;

// `IsConstructor` abstract operation
// https://tc39.es/ecma262/#sec-isconstructor
var isConstructor = !construct || fails(function () {
  var called;
  return isConstructorModern(isConstructorModern.call)
    || !isConstructorModern(Object)
    || !isConstructorModern(function () { called = true; })
    || called;
}) ? isConstructorLegacy : isConstructorModern;

var SPECIES = wellKnownSymbol('species');
var $Array = Array;

// a part of `ArraySpeciesCreate` abstract operation
// https://tc39.es/ecma262/#sec-arrayspeciescreate
var arraySpeciesConstructor = function (originalArray) {
  var C;
  if (isArray(originalArray)) {
    C = originalArray.constructor;
    // cross-realm fallback
    if (isConstructor(C) && (C === $Array || isArray(C.prototype))) C = undefined;
    else if (isObject(C)) {
      C = C[SPECIES];
      if (C === null) C = undefined;
    }
  } return C === undefined ? $Array : C;
};

// `ArraySpeciesCreate` abstract operation
// https://tc39.es/ecma262/#sec-arrayspeciescreate
var arraySpeciesCreate = function (originalArray, length) {
  return new (arraySpeciesConstructor(originalArray))(length === 0 ? 0 : length);
};

var createProperty = function (object, key, value) {
  if (descriptors) objectDefineProperty.f(object, key, createPropertyDescriptor(0, value));
  else object[key] = value;
};

// `Array.prototype.{ forEach, map, filter, some, every, find, findIndex, filterReject }` methods implementation
var createMethod$1 = function (TYPE) {
  var IS_MAP = TYPE === 1;
  var IS_FILTER = TYPE === 2;
  var IS_SOME = TYPE === 3;
  var IS_EVERY = TYPE === 4;
  var IS_FIND_INDEX = TYPE === 6;
  var IS_FILTER_REJECT = TYPE === 7;
  var NO_HOLES = TYPE === 5 || IS_FIND_INDEX;
  return function ($this, callbackfn, that) {
    var O = toObject($this);
    var self = indexedObject(O);
    var length = lengthOfArrayLike(self);
    var boundFunction = functionBindContext(callbackfn, that);
    var index = 0;
    var resIndex = 0;
    var target = IS_MAP ? arraySpeciesCreate($this, length) : IS_FILTER || IS_FILTER_REJECT ? arraySpeciesCreate($this, 0) : undefined;
    var value, result;
    for (;length > index; index++) if (NO_HOLES || index in self) {
      value = self[index];
      result = boundFunction(value, index, O);
      if (TYPE) {
        if (IS_MAP) createProperty(target, index, result);    // map
        else if (result) switch (TYPE) {
          case 3: return true;                                // some
          case 5: return value;                               // find
          case 6: return index;                               // findIndex
          case 2: createProperty(target, resIndex++, value);  // filter
        } else switch (TYPE) {
          case 4: return false;                               // every
          case 7: createProperty(target, resIndex++, value);  // filterReject
        }
      }
    }
    return IS_FIND_INDEX ? -1 : IS_SOME || IS_EVERY ? IS_EVERY : target;
  };
};

var arrayIteration = {
  // `Array.prototype.forEach` method
  // https://tc39.es/ecma262/#sec-array.prototype.foreach
  forEach: createMethod$1(0),
  // `Array.prototype.map` method
  // https://tc39.es/ecma262/#sec-array.prototype.map
  map: createMethod$1(1),
  // `Array.prototype.filter` method
  // https://tc39.es/ecma262/#sec-array.prototype.filter
  filter: createMethod$1(2),
  // `Array.prototype.some` method
  // https://tc39.es/ecma262/#sec-array.prototype.some
  some: createMethod$1(3),
  // `Array.prototype.every` method
  // https://tc39.es/ecma262/#sec-array.prototype.every
  every: createMethod$1(4),
  // `Array.prototype.find` method
  // https://tc39.es/ecma262/#sec-array.prototype.find
  find: createMethod$1(5),
  // `Array.prototype.findIndex` method
  // https://tc39.es/ecma262/#sec-array.prototype.findIndex
  findIndex: createMethod$1(6),
  // `Array.prototype.filterReject` method
  // https://github.com/tc39/proposal-array-filtering
  filterReject: createMethod$1(7)
};

var $forEach = arrayIteration.forEach;

var HIDDEN = sharedKey('hidden');
var SYMBOL = 'Symbol';
var PROTOTYPE$1 = 'prototype';

var setInternalState = internalState.set;
var getInternalState = internalState.getterFor(SYMBOL);

var ObjectPrototype = Object[PROTOTYPE$1];
var $Symbol = globalThis_1.Symbol;
var SymbolPrototype = $Symbol && $Symbol[PROTOTYPE$1];
var RangeError = globalThis_1.RangeError;
var TypeError$2 = globalThis_1.TypeError;
var QObject = globalThis_1.QObject;
var nativeGetOwnPropertyDescriptor = objectGetOwnPropertyDescriptor.f;
var nativeDefineProperty = objectDefineProperty.f;
var nativeGetOwnPropertyNames = objectGetOwnPropertyNamesExternal.f;
var nativePropertyIsEnumerable = objectPropertyIsEnumerable.f;
var push$1 = functionUncurryThis([].push);

var AllSymbols = shared('symbols');
var ObjectPrototypeSymbols = shared('op-symbols');
var WellKnownSymbolsStore$1 = shared('wks');

// Don't use setters in Qt Script, https://github.com/zloirock/core-js/issues/173
var USE_SETTER = !QObject || !QObject[PROTOTYPE$1] || !QObject[PROTOTYPE$1].findChild;

// fallback for old Android, https://code.google.com/p/v8/issues/detail?id=687
var fallbackDefineProperty = function (O, P, Attributes) {
  var ObjectPrototypeDescriptor = nativeGetOwnPropertyDescriptor(ObjectPrototype, P);
  if (ObjectPrototypeDescriptor) delete ObjectPrototype[P];
  nativeDefineProperty(O, P, Attributes);
  if (ObjectPrototypeDescriptor && O !== ObjectPrototype) {
    nativeDefineProperty(ObjectPrototype, P, ObjectPrototypeDescriptor);
  } return O;
};

var setSymbolDescriptor = descriptors && fails(function () {
  return objectCreate(nativeDefineProperty({}, 'a', {
    get: function () { return nativeDefineProperty(this, 'a', { value: 7 }).a; }
  })).a !== 7;
}) ? fallbackDefineProperty : nativeDefineProperty;

var wrap = function (tag, description) {
  var symbol = AllSymbols[tag] = objectCreate(SymbolPrototype);
  setInternalState(symbol, {
    type: SYMBOL,
    tag: tag,
    description: description
  });
  if (!descriptors) symbol.description = description;
  return symbol;
};

var $defineProperty$1 = function defineProperty(O, P, Attributes) {
  if (O === ObjectPrototype) $defineProperty$1(ObjectPrototypeSymbols, P, Attributes);
  anObject(O);
  var key = toPropertyKey(P);
  anObject(Attributes);
  if (hasOwnProperty_1(AllSymbols, key)) {
    // first definition - default non-enumerable; redefinition - preserve existing state
    if (!('enumerable' in Attributes) ? !hasOwnProperty_1(O, key) || (hasOwnProperty_1(O, HIDDEN) && O[HIDDEN][key]) : !Attributes.enumerable) {
      if (!hasOwnProperty_1(O, HIDDEN)) nativeDefineProperty(O, HIDDEN, createPropertyDescriptor(1, objectCreate(null)));
      O[HIDDEN][key] = true;
    } else {
      if (hasOwnProperty_1(O, HIDDEN) && O[HIDDEN][key]) O[HIDDEN][key] = false;
      Attributes = objectCreate(Attributes, { enumerable: createPropertyDescriptor(0, false) });
    } return setSymbolDescriptor(O, key, Attributes);
  } return nativeDefineProperty(O, key, Attributes);
};

var $defineProperties = function defineProperties(O, Properties) {
  anObject(O);
  var properties = toIndexedObject(Properties);
  var keys = objectKeys(properties).concat($getOwnPropertySymbols(properties));
  $forEach(keys, function (key) {
    if (!descriptors || functionCall($propertyIsEnumerable$1, properties, key)) $defineProperty$1(O, key, properties[key]);
  });
  return O;
};

var $create = function create(O, Properties) {
  return Properties === undefined ? objectCreate(O) : $defineProperties(objectCreate(O), Properties);
};

var $propertyIsEnumerable$1 = function propertyIsEnumerable(V) {
  var P = toPropertyKey(V);
  var enumerable = functionCall(nativePropertyIsEnumerable, this, P);
  if (this === ObjectPrototype && hasOwnProperty_1(AllSymbols, P) && !hasOwnProperty_1(ObjectPrototypeSymbols, P)) return false;
  return enumerable || !hasOwnProperty_1(this, P) || !hasOwnProperty_1(AllSymbols, P) || hasOwnProperty_1(this, HIDDEN) && this[HIDDEN][P]
    ? enumerable : true;
};

var $getOwnPropertyDescriptor$2 = function getOwnPropertyDescriptor(O, P) {
  var it = toIndexedObject(O);
  var key = toPropertyKey(P);
  if (it === ObjectPrototype && hasOwnProperty_1(AllSymbols, key) && !hasOwnProperty_1(ObjectPrototypeSymbols, key)) return;
  var descriptor = nativeGetOwnPropertyDescriptor(it, key);
  if (descriptor && hasOwnProperty_1(AllSymbols, key) && !(hasOwnProperty_1(it, HIDDEN) && it[HIDDEN][key])) {
    descriptor.enumerable = true;
  }
  return descriptor;
};

var $getOwnPropertyNames$1 = function getOwnPropertyNames(O) {
  var names = nativeGetOwnPropertyNames(toIndexedObject(O));
  var result = [];
  $forEach(names, function (key) {
    if (!hasOwnProperty_1(AllSymbols, key) && !hasOwnProperty_1(hiddenKeys, key)) push$1(result, key);
  });
  return result;
};

var $getOwnPropertySymbols = function (O) {
  var IS_OBJECT_PROTOTYPE = O === ObjectPrototype;
  var names = nativeGetOwnPropertyNames(IS_OBJECT_PROTOTYPE ? ObjectPrototypeSymbols : toIndexedObject(O));
  var result = [];
  $forEach(names, function (key) {
    if (hasOwnProperty_1(AllSymbols, key) && (!IS_OBJECT_PROTOTYPE || hasOwnProperty_1(ObjectPrototype, key))) {
      push$1(result, AllSymbols[key]);
    }
  });
  return result;
};

// `Symbol` constructor
// https://tc39.es/ecma262/#sec-symbol-constructor
if (!symbolConstructorDetection) {
  $Symbol = function Symbol() {
    if (objectIsPrototypeOf(SymbolPrototype, this)) throw new TypeError$2('Symbol is not a constructor');
    var description = !arguments.length || arguments[0] === undefined ? undefined : toString_1(arguments[0]);
    var tag = uid(description);
    var setter = function (value) {
      var $this = this === undefined ? globalThis_1 : this;
      if ($this === ObjectPrototype) functionCall(setter, ObjectPrototypeSymbols, value);
      if (hasOwnProperty_1($this, HIDDEN) && hasOwnProperty_1($this[HIDDEN], tag)) $this[HIDDEN][tag] = false;
      var descriptor = createPropertyDescriptor(1, value);
      try {
        setSymbolDescriptor($this, tag, descriptor);
      } catch (error) {
        if (!(error instanceof RangeError)) throw error;
        fallbackDefineProperty($this, tag, descriptor);
      }
    };
    if (descriptors && USE_SETTER) setSymbolDescriptor(ObjectPrototype, tag, { configurable: true, set: setter });
    return wrap(tag, description);
  };

  SymbolPrototype = $Symbol[PROTOTYPE$1];

  defineBuiltIn(SymbolPrototype, 'toString', function toString() {
    return getInternalState(this).tag;
  });

  defineBuiltIn($Symbol, 'withoutSetter', function (description) {
    return wrap(uid(description), description);
  });

  objectPropertyIsEnumerable.f = $propertyIsEnumerable$1;
  objectDefineProperty.f = $defineProperty$1;
  objectDefineProperties.f = $defineProperties;
  objectGetOwnPropertyDescriptor.f = $getOwnPropertyDescriptor$2;
  objectGetOwnPropertyNames.f = objectGetOwnPropertyNamesExternal.f = $getOwnPropertyNames$1;
  objectGetOwnPropertySymbols.f = $getOwnPropertySymbols;

  wellKnownSymbolWrapped.f = function (name) {
    return wrap(wellKnownSymbol(name), name);
  };

  if (descriptors) {
    // https://tc39.es/ecma262/#sec-symbol.prototype.description
    defineBuiltInAccessor(SymbolPrototype, 'description', {
      configurable: true,
      get: function description() {
        return getInternalState(this).description;
      }
    });
    {
      defineBuiltIn(ObjectPrototype, 'propertyIsEnumerable', $propertyIsEnumerable$1, { unsafe: true });
    }
  }
}

_export({ global: true, constructor: true, wrap: true, forced: !symbolConstructorDetection, sham: !symbolConstructorDetection }, {
  Symbol: $Symbol
});

$forEach(objectKeys(WellKnownSymbolsStore$1), function (name) {
  wellKnownSymbolDefine(name);
});

_export({ target: SYMBOL, stat: true, forced: !symbolConstructorDetection }, {
  useSetter: function () { USE_SETTER = true; },
  useSimple: function () { USE_SETTER = false; }
});

_export({ target: 'Object', stat: true, forced: !symbolConstructorDetection, sham: !descriptors }, {
  // `Object.create` method
  // https://tc39.es/ecma262/#sec-object.create
  create: $create,
  // `Object.defineProperty` method
  // https://tc39.es/ecma262/#sec-object.defineproperty
  defineProperty: $defineProperty$1,
  // `Object.defineProperties` method
  // https://tc39.es/ecma262/#sec-object.defineproperties
  defineProperties: $defineProperties,
  // `Object.getOwnPropertyDescriptor` method
  // https://tc39.es/ecma262/#sec-object.getownpropertydescriptors
  getOwnPropertyDescriptor: $getOwnPropertyDescriptor$2
});

_export({ target: 'Object', stat: true, forced: !symbolConstructorDetection }, {
  // `Object.getOwnPropertyNames` method
  // https://tc39.es/ecma262/#sec-object.getownpropertynames
  getOwnPropertyNames: $getOwnPropertyNames$1
});

// `Symbol.prototype[@@toPrimitive]` method
// https://tc39.es/ecma262/#sec-symbol.prototype-@@toprimitive
symbolDefineToPrimitive();

// `Symbol.prototype[@@toStringTag]` property
// https://tc39.es/ecma262/#sec-symbol.prototype-@@tostringtag
setToStringTag($Symbol, SYMBOL);

hiddenKeys[HIDDEN] = true;

/* eslint-disable es/no-symbol -- safe */
var symbolRegistryDetection = symbolConstructorDetection && !!Symbol['for'] && !!Symbol.keyFor;

var StringToSymbolRegistry = shared('string-to-symbol-registry');
var SymbolToStringRegistry = shared('symbol-to-string-registry');

// `Symbol.for` method
// https://tc39.es/ecma262/#sec-symbol.for
_export({ target: 'Symbol', stat: true, forced: !symbolRegistryDetection }, {
  'for': function (key) {
    var string = toString_1(key);
    if (hasOwnProperty_1(StringToSymbolRegistry, string)) return StringToSymbolRegistry[string];
    var symbol = getBuiltIn('Symbol')(string);
    StringToSymbolRegistry[string] = symbol;
    SymbolToStringRegistry[symbol] = string;
    return symbol;
  }
});

var SymbolToStringRegistry$1 = shared('symbol-to-string-registry');

// `Symbol.keyFor` method
// https://tc39.es/ecma262/#sec-symbol.keyfor
_export({ target: 'Symbol', stat: true, forced: !symbolRegistryDetection }, {
  keyFor: function keyFor(sym) {
    if (!isSymbol(sym)) throw new TypeError(tryToString(sym) + ' is not a symbol');
    if (hasOwnProperty_1(SymbolToStringRegistry$1, sym)) return SymbolToStringRegistry$1[sym];
  }
});

var getInternalState$1 = internalState.get;

var isRawJson = function isRawJSON(O) {
  if (!isObject(O)) return false;
  var state = getInternalState$1(O);
  return !!state && state.type === 'RawJSON';
};

// `thisNumberValue` abstract operation
// https://tc39.es/ecma262/#sec-thisnumbervalue
var thisNumberValue = functionUncurryThis(1.1.valueOf);

var $SyntaxError = SyntaxError;
var $parseInt = parseInt;
var fromCharCode = String.fromCharCode;
var at = functionUncurryThis(''.charAt);
var slice = functionUncurryThis(''.slice);
var exec$1 = functionUncurryThis(/./.exec);

var codePoints = {
  '\\"': '"',
  '\\\\': '\\',
  '\\/': '/',
  '\\b': '\b',
  '\\f': '\f',
  '\\n': '\n',
  '\\r': '\r',
  '\\t': '\t'
};

var IS_4_HEX_DIGITS = /^[\da-f]{4}$/i;
// eslint-disable-next-line regexp/no-control-character -- safe
var IS_C0_CONTROL_CODE = /^[\u0000-\u001F]$/;

var parseJsonString = function (source, i) {
  var unterminated = true;
  var value = '';
  while (i < source.length) {
    var chr = at(source, i);
    if (chr === '\\') {
      var twoChars = slice(source, i, i + 2);
      if (hasOwnProperty_1(codePoints, twoChars)) {
        value += codePoints[twoChars];
        i += 2;
      } else if (twoChars === '\\u') {
        i += 2;
        var fourHexDigits = slice(source, i, i + 4);
        if (!exec$1(IS_4_HEX_DIGITS, fourHexDigits)) throw new $SyntaxError('Bad Unicode escape at: ' + i);
        value += fromCharCode($parseInt(fourHexDigits, 16));
        i += 4;
      } else throw new $SyntaxError('Unknown escape sequence: "' + twoChars + '"');
    } else if (chr === '"') {
      unterminated = false;
      i++;
      break;
    } else {
      if (exec$1(IS_C0_CONTROL_CODE, chr)) throw new $SyntaxError('Bad control character in string literal at: ' + i);
      value += chr;
      i++;
    }
  }
  if (unterminated) throw new $SyntaxError('Unterminated string at: ' + i);
  return { value: value, end: i };
};

/* eslint-disable es/no-json -- safe */


var nativeRawJson = !fails(function () {
  var unsafeInt = '9007199254740993';
  // eslint-disable-next-line es/no-json-rawjson -- feature detection
  var raw = JSON.rawJSON(unsafeInt);
  // eslint-disable-next-line es/no-json-israwjson -- feature detection
  return !JSON.isRawJSON(raw) || JSON.stringify(raw) !== unsafeInt;
});

var includes = arrayIncludes.includes;







var $String$4 = String;
var $TypeError$6 = TypeError;
var $stringify = getBuiltIn('JSON', 'stringify');
var $BigInt = getBuiltIn('BigInt');
var stringValueOf = functionUncurryThis(''.valueOf);
var booleanValueOf = functionUncurryThis(true.valueOf);
var bigIntValueOf = $BigInt && functionUncurryThis($BigInt.prototype.valueOf);
var exec$2 = functionUncurryThis(/./.exec);
var charAt = functionUncurryThis(''.charAt);
var charCodeAt = functionUncurryThis(''.charCodeAt);
var replace = functionUncurryThis(''.replace);
var slice$1 = functionUncurryThis(''.slice);
var push$2 = functionUncurryThis([].push);
var pop = functionUncurryThis([].pop);
var numberToString = functionUncurryThis(1.1.toString);

var surrogates = /[\uD800-\uDFFF]/g;
var leadingSurrogates = /^[\uD800-\uDBFF]$/;
var trailingSurrogates = /^[\uDC00-\uDFFF]$/;
var digits = /^\d+$/;

// a placeholder of a raw JSON value
var RAW_MARK = uid();
// a prefix of keys of a reordered object, see `createOrderedObject`
var KEY_MARK = uid();
// the last key of a reordered object, marks the end of its serialization
var END_MARK = uid();
var RAW_MARK_LENGTH = RAW_MARK.length;
var KEY_MARK_LENGTH = KEY_MARK.length;

var WRONG_SYMBOLS_CONVERSION = !symbolConstructorDetection || fails(function () {
  var symbol = getBuiltIn('Symbol')('stringify detection');
  // MS Edge converts symbol values to JSON as {}
  return $stringify([symbol]) !== '[null]'
    // WebKit converts symbol values to JSON as null
    || $stringify({ a: symbol }) !== '{}'
    // V8 throws on boxed symbols
    || $stringify(Object(symbol)) !== '{}';
});

// https://github.com/tc39/proposal-well-formed-stringify
var ILL_FORMED_UNICODE = fails(function () {
  return $stringify('\uDF06\uD834') !== '"\\udf06\\ud834"'
    || $stringify('\uDEAD') !== '"\\udead"';
});

var isRawJSONValue = nativeRawJson ? getBuiltIn('JSON', 'isRawJSON') : isRawJson;

var stringifyWithProperSymbolsConversion = WRONG_SYMBOLS_CONVERSION ? function (it, replacer, space) {
  return $stringify(it, function (key, value) {
    var replaced = functionCall(replacer, this, key, value);
    if (!isSymbol(replaced)) return replaced;
  }, space);
} : $stringify;

var fixIllFormedJSON = function (match, offset, string) {
  var prev = charAt(string, offset - 1);
  var next = charAt(string, offset + 1);
  if (
    (exec$2(leadingSurrogates, match) && !exec$2(trailingSurrogates, next)) ||
    (exec$2(trailingSurrogates, match) && !exec$2(leadingSurrogates, prev))
  ) {
    return '\\u' + numberToString(charCodeAt(match, 0), 16);
  } return match;
};

// `PropertyList` of `JSON.stringify`
// https://tc39.es/ecma262/#sec-json.stringify
var getPropertyList = function (replacer) {
  if (!isArray(replacer)) return;
  var rawLength = replacer.length;
  var propertyList = [];
  // a null prototype object is used as a set of already added keys to keep the deduplication linear
  var addedKeys = objectCreate(null);
  for (var i = 0; i < rawLength; i++) {
    var element = replacer[i];
    var key;
    if (typeof element == 'string') key = element;
    else if (typeof element == 'number' || classofRaw(element) === 'Number' || classofRaw(element) === 'String') key = toString_1(element);
    else continue;
    if (!hasOwnProperty_1(addedKeys, key)) {
      addedKeys[key] = true;
      push$2(propertyList, key);
    }
  }
  return propertyList;
};

// values with such an internal slot are unwrapped by `SerializeJSONProperty` instead of being serialized as objects
var hasInternalSlot = function (valueOf, it) {
  try {
    valueOf(it);
    return true;
  } catch (error) {
    return false;
  }
};

// the slot check is expensive, so it's performed only for the kind reported by the value itself -
// a value lying about its kind via `Symbol.toStringTag` is serialized as an ordinary object
var isBoxedPrimitive = function (it) {
  var kind = classofRaw(it);
  return (kind === 'Number' && hasInternalSlot(thisNumberValue, it))
    || (kind === 'String' && hasInternalSlot(stringValueOf, it))
    || (kind === 'Boolean' && hasInternalSlot(booleanValueOf, it))
    || (!!bigIntValueOf && kind === 'BigInt' && hasInternalSlot(bigIntValueOf, it));
};

// only objects serialized by `SerializeJSONObject` are affected by the property list
var isSerializedAsObject = function (it) {
  if (!isObject(it) || isCallable(it) || isArray(it)) return false;
  try {
    return !isBoxedPrimitive(it);
  // `classof` reads `Symbol.toStringTag`, so a proxy could throw - it has no internal slots anyway
  } catch (error) {
    return true;
  }
};

// the engine unwraps it in the same order as it would read the original property,
// so the property is read lazily and `toJSON` is called once and with the original key
var createElementHolder = function (holder, key) {
  return {
    toJSON: function () {
      var element = holder[key];
      if (isObject(element) || typeof element == 'bigint') {
        var elementToJSON = element.toJSON;
        if (isCallable(elementToJSON)) element = functionCall(elementToJSON, element, key);
      } return element;
    }
  };
};

// own keys of objects are sorted - integer-like keys are moved to the beginning,
// so such keys should be marked and restored in the serialized string
var getKeyPrefix = function (propertyList) {
  for (var i = 0, length = propertyList.length; i < length; i++) {
    if (exec$2(digits, propertyList[i])) return KEY_MARK;
  } return '';
};

// `SerializeJSONObject` iterates the property list, so the value is replaced with an object with keys in this order
var createOrderedObject = function (value, propertyList, keyPrefix) {
  // keys are not marked if the property list has no integer-like keys, so `Object.prototype`
  // with a setter, a non-writable property or `__proto__` should not intercept the assignment
  var ordered = objectCreate(null);
  for (var i = 0, length = propertyList.length; i < length; i++) {
    var key = propertyList[i];
    ordered[keyPrefix + key] = createElementHolder(value, key);
  }
  ordered[END_MARK] = null;
  return ordered;
};

// `JSON.stringify` method
// https://tc39.es/ecma262/#sec-json.stringify
// https://github.com/tc39/proposal-json-parse-with-source
if ($stringify) _export({ target: 'JSON', stat: true, arity: 3, forced: WRONG_SYMBOLS_CONVERSION || ILL_FORMED_UNICODE || !nativeRawJson }, {
  stringify: function stringify(text, replacer, space) {
    var replacerFunction = isCallable(replacer) ? replacer : undefined;
    var propertyList = replacerFunction ? undefined : getPropertyList(replacer);
    var keyPrefix = propertyList && getKeyPrefix(propertyList);
    var rawStrings = [];
    var openObjects = [];
    var parentOrdered = [];
    var currentOrdered;
    var marked = false;
    var root = true;

    var json = stringifyWithProperSymbolsConversion(text, function (key, value) {
      // some old implementations (like WebKit) could pass numbers as keys
      key = $String$4(key);

      if (propertyList) {
        if (key === END_MARK) {
          pop(openObjects);
          currentOrdered = pop(parentOrdered);
          return;
        }
        if (root) root = false;
        // the innermost reordered object already contains only keys of the property list and arrays are not
        // affected by it, the rest of objects (like objects with a fake `Symbol.toStringTag`) are filtered here
        else if (this !== currentOrdered && !isArray(this) && !includes(propertyList, key)) return;
      } else if (replacerFunction) value = functionCall(replacerFunction, this, key, value);

      if (isRawJSONValue(value)) {
        if (nativeRawJson) return value;
        marked = true;
        return RAW_MARK + (push$2(rawStrings, value.rawJSON) - 1);
      }

      if (propertyList && isSerializedAsObject(value)) {
        // reordered objects are new each time, so cycles should be detected before the engine does it
        if (includes(openObjects, value)) throw new $TypeError$6('Converting circular structure to JSON');
        var ordered = createOrderedObject(value, propertyList, keyPrefix);
        push$2(openObjects, value);
        push$2(parentOrdered, currentOrdered);
        currentOrdered = ordered;
        if (keyPrefix) marked = true;
        return ordered;
      }

      return value;
    }, space);

    if (typeof json != 'string') return json;

    if (ILL_FORMED_UNICODE) json = replace(json, surrogates, fixIllFormedJSON);

    if (!marked) return json;

    var result = '';
    var length = json.length;

    for (var i = 0; i < length; i++) {
      var chr = charAt(json, i);
      if (chr === '"') {
        var end = parseJsonString(json, ++i).end - 1;
        var string = slice$1(json, i, end);
        if (slice$1(string, 0, RAW_MARK_LENGTH) === RAW_MARK) result += rawStrings[slice$1(string, RAW_MARK_LENGTH)];
        else if (slice$1(string, 0, KEY_MARK_LENGTH) === KEY_MARK) result += '"' + slice$1(string, KEY_MARK_LENGTH) + '"';
        else result += '"' + string + '"';
        i = end;
      } else result += chr;
    }

    return result;
  }
});

// V8 ~ Chrome 38 and 39 `Object.getOwnPropertySymbols` fails on primitives
// https://bugs.chromium.org/p/v8/issues/detail?id=3443
var FORCED = !symbolConstructorDetection || fails(function () { objectGetOwnPropertySymbols.f(1); });

// `Object.getOwnPropertySymbols` method
// https://tc39.es/ecma262/#sec-object.getownpropertysymbols
_export({ target: 'Object', stat: true, forced: FORCED }, {
  getOwnPropertySymbols: function getOwnPropertySymbols(it) {
    var $getOwnPropertySymbols = objectGetOwnPropertySymbols.f;
    return $getOwnPropertySymbols ? $getOwnPropertySymbols(toObject(it)) : [];
  }
});

var NativeSymbol = globalThis_1.Symbol;
var SymbolPrototype$1 = NativeSymbol && NativeSymbol.prototype;

if (descriptors && isCallable(NativeSymbol) && (!('description' in SymbolPrototype$1) ||
  // Safari 12 bug
  NativeSymbol().description !== undefined
)) {
  var EmptyStringDescriptionStore = {};
  // wrap Symbol constructor for correct work with undefined description
  var SymbolWrapper = function Symbol() {
    var description = arguments.length < 1 || arguments[0] === undefined ? undefined : toString_1(arguments[0]);
    var result = objectIsPrototypeOf(SymbolPrototype$1, this)
      // eslint-disable-next-line sonarjs/inconsistent-function-call -- ok
      ? new NativeSymbol(description)
      // in Edge 13, String(Symbol(undefined)) === 'Symbol(undefined)'
      : description === undefined ? NativeSymbol() : NativeSymbol(description);
    if (description === '') EmptyStringDescriptionStore[result] = true;
    return result;
  };

  copyConstructorProperties(SymbolWrapper, NativeSymbol);
  // wrap Symbol.for for correct handling of empty string descriptions
  var nativeFor = SymbolWrapper['for'];
  SymbolWrapper['for'] = { 'for': function (key) {
    var stringKey = toString_1(key);
    var symbol = functionCall(nativeFor, this, stringKey);
    if (stringKey === '') EmptyStringDescriptionStore[symbol] = true;
    return symbol;
  } }['for'];
  SymbolWrapper.prototype = SymbolPrototype$1;
  SymbolPrototype$1.constructor = SymbolWrapper;

  var NATIVE_SYMBOL = String(NativeSymbol('description detection')) === 'Symbol(description detection)';
  var thisSymbolValue = functionUncurryThis(SymbolPrototype$1.valueOf);
  var symbolDescriptiveString = functionUncurryThis(SymbolPrototype$1.toString);
  var regexp = /^Symbol\((.*)\)[^)]+$/;
  var replace$1 = functionUncurryThis(''.replace);
  var stringSlice$1 = functionUncurryThis(''.slice);

  defineBuiltInAccessor(SymbolPrototype$1, 'description', {
    configurable: true,
    get: function description() {
      var symbol = thisSymbolValue(this);
      if (hasOwnProperty_1(EmptyStringDescriptionStore, symbol)) return '';
      var string = symbolDescriptiveString(symbol);
      var desc = NATIVE_SYMBOL ? stringSlice$1(string, 7, -1) : replace$1(string, regexp, '$1');
      return desc === '' ? undefined : desc;
    }
  });

  _export({ global: true, constructor: true, forced: true }, {
    Symbol: SymbolWrapper
  });
}

// `Symbol.iterator` well-known symbol
// https://tc39.es/ecma262/#sec-symbol.iterator
wellKnownSymbolDefine('iterator');

var $TypeError$7 = TypeError;
var MAX_SAFE_INTEGER = 0x1FFFFFFFFFFFFF; // 2 ** 53 - 1 == 9007199254740991

var doesNotExceedSafeInteger = function (it) {
  if (it > MAX_SAFE_INTEGER) throw new $TypeError$7('Maximum allowed index exceeded');
  return it;
};

var $TypeError$8 = TypeError;
// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var getOwnPropertyDescriptor$2 = Object.getOwnPropertyDescriptor;

// Safari < 13 does not throw an error in this case
var SILENT_ON_NON_WRITABLE_LENGTH_SET = descriptors && !function () {
  // makes no sense without proper strict mode support
  if (this !== undefined) return true;
  try {
    // eslint-disable-next-line es/no-object-defineproperty -- safe
    Object.defineProperty([], 'length', { writable: false }).length = 1;
  } catch (error) {
    return error instanceof TypeError;
  }
}();

var arraySetLength = SILENT_ON_NON_WRITABLE_LENGTH_SET ? function (O, length) {
  if (isArray(O) && !getOwnPropertyDescriptor$2(O, 'length').writable) {
    throw new $TypeError$8('Cannot set read only .length');
  } return O.length = length;
} : function (O, length) {
  return O.length = length;
};

var SPECIES$1 = wellKnownSymbol('species');

var arrayMethodHasSpeciesSupport = function (METHOD_NAME) {
  // We can't use this feature detection in V8 since it causes
  // deoptimization and serious performance degradation
  // https://github.com/zloirock/core-js/issues/677
  return environmentV8Version >= 51 || !fails(function () {
    var array = [];
    var constructor = array.constructor = {};
    constructor[SPECIES$1] = function () {
      return { foo: 1 };
    };
    return array[METHOD_NAME](Boolean).foo !== 1;
  });
};

var IS_CONCAT_SPREADABLE = wellKnownSymbol('isConcatSpreadable');

// We can't use this feature detection in V8 since it causes
// deoptimization and serious performance degradation
// https://github.com/zloirock/core-js/issues/679
var IS_CONCAT_SPREADABLE_SUPPORT = environmentV8Version >= 51 || !fails(function () {
  var array = [];
  array[IS_CONCAT_SPREADABLE] = false;
  return array.concat()[0] !== array;
});

var isConcatSpreadable = function (O) {
  if (!isObject(O)) return false;
  var spreadable = O[IS_CONCAT_SPREADABLE];
  return spreadable !== undefined ? !!spreadable : isArray(O);
};

var FORCED$1 = !IS_CONCAT_SPREADABLE_SUPPORT || !arrayMethodHasSpeciesSupport('concat');

// `Array.prototype.concat` method
// https://tc39.es/ecma262/#sec-array.prototype.concat
// with adding support of @@isConcatSpreadable and @@species
_export({ target: 'Array', proto: true, arity: 1, forced: FORCED$1 }, {
  // eslint-disable-next-line no-unused-vars -- required for `.length`
  concat: function concat(arg) {
    var O = toObject(this);
    var A = arraySpeciesCreate(O, 0);
    var n = 0;
    var i, k, length, len, E;
    for (i = -1, length = arguments.length; i < length; i++) {
      E = i === -1 ? O : arguments[i];
      if (isConcatSpreadable(E)) {
        len = lengthOfArrayLike(E);
        doesNotExceedSafeInteger(n + len);
        for (k = 0; k < len; k++, n++) if (k in E) createProperty(A, n, E[k]);
      } else {
        doesNotExceedSafeInteger(n + 1);
        createProperty(A, n++, E);
      }
    }
    arraySetLength(A, n);
    return A;
  }
});

var iteratorClose = function (iterator, kind, value) {
  var innerResult, innerError;
  anObject(iterator);
  try {
    innerResult = getMethod(iterator, 'return');
    if (!innerResult) {
      if (kind === 'throw') throw value;
      return value;
    }
    innerResult = functionCall(innerResult, iterator);
  } catch (error) {
    innerError = true;
    innerResult = error;
  }
  if (kind === 'throw') throw value;
  if (innerError) throw innerResult;
  anObject(innerResult);
  return value;
};

// call something on iterator step with safe closing on error
var callWithSafeIterationClosing = function (iterator, fn, value, ENTRIES) {
  try {
    return ENTRIES ? fn(anObject(value)[0], value[1]) : fn(value);
  } catch (error) {
    iteratorClose(iterator, 'throw', error);
  }
};

var iterators = Object.create ? Object.create(null) : {};

var ITERATOR = wellKnownSymbol('iterator');
var ArrayPrototype = Array.prototype;

// check on default Array iterator
var isArrayIteratorMethod = function (it) {
  return it !== undefined && (iterators.Array === it || ArrayPrototype[ITERATOR] === it);
};

var ITERATOR$1 = wellKnownSymbol('iterator');
var ArrayPrototype$1 = Array.prototype;

var getIteratorMethodInternal = function (it) {
  if (!isNullOrUndefined(it)) return getMethod(it, ITERATOR$1)
    || getMethod(it, '@@iterator')
    || (classofRaw(it) === 'Arguments' ? ArrayPrototype$1[ITERATOR$1] : undefined);
};

var $TypeError$9 = TypeError;

var getIteratorInternal = function (argument, usingIterator) {
  var iteratorMethod = arguments.length < 2 ? getIteratorMethodInternal(argument) : usingIterator;
  if (isCallable(iteratorMethod)) return anObject(functionCall(iteratorMethod, argument));
  throw new $TypeError$9(tryToString(argument) + ' is not iterable');
};

var $Array$1 = Array;

// `Array.from` method implementation
// https://tc39.es/ecma262/#sec-array.from
var arrayFrom = function from(arrayLike /* , mapfn = undefined, thisArg = undefined */) {
  var IS_CONSTRUCTOR = isConstructor(this);
  var argumentsLength = arguments.length;
  var mapfn = argumentsLength > 1 ? arguments[1] : undefined;
  var mapping = mapfn !== undefined;
  if (mapping) mapfn = functionBindContext(mapfn, argumentsLength > 2 ? arguments[2] : undefined);
  var O = toObject(arrayLike);
  var iteratorMethod = getIteratorMethodInternal(O);
  var index = 0;
  var length, result, step, iterator, next, value;
  // if the target is not iterable or it's an array with the default iterator - use a simple case
  if (iteratorMethod && !(this === $Array$1 && isArrayIteratorMethod(iteratorMethod))) {
    result = IS_CONSTRUCTOR ? new this() : [];
    iterator = getIteratorInternal(O, iteratorMethod);
    next = iterator.next;
    for (;!(step = functionCall(next, iterator)).done; index++) {
      try {
        doesNotExceedSafeInteger(index);
      } catch (error) {
        iteratorClose(iterator, 'throw', error);
      }
      value = mapping ? callWithSafeIterationClosing(iterator, mapfn, [step.value, index], true) : step.value;
      try {
        createProperty(result, index, value);
      } catch (error) {
        iteratorClose(iterator, 'throw', error);
      }
    }
  } else {
    length = lengthOfArrayLike(O);
    result = IS_CONSTRUCTOR ? new this(length) : $Array$1(length);
    for (;length > index; index++) {
      value = mapping ? mapfn(O[index], index) : O[index];
      createProperty(result, index, value);
    }
  }
  arraySetLength(result, index);
  return result;
};

var ITERATOR$2 = wellKnownSymbol('iterator');
var SAFE_CLOSING = false;

try {
  var called = 0;
  var iteratorWithReturn = {
    next: function () {
      return { done: !!called++ };
    },
    'return': function () {
      SAFE_CLOSING = true;
    }
  };
  // eslint-disable-next-line unicorn/no-immediate-mutation -- ES3 syntax limitation
  iteratorWithReturn[ITERATOR$2] = function () {
    return this;
  };
  // eslint-disable-next-line es/no-array-from, no-throw-literal -- required for testing
  Array.from(iteratorWithReturn, function () { throw 2; });
} catch (error) { /* empty */ }

var checkCorrectnessOfIteration = function (exec, SKIP_CLOSING) {
  try {
    if (!SKIP_CLOSING && !SAFE_CLOSING) return false;
  } catch (error) { return false; } // workaround of old WebKit + `eval` bug
  var ITERATION_SUPPORT = false;
  try {
    var object = {};
    // eslint-disable-next-line unicorn/no-immediate-mutation -- ES3 syntax limitation
    object[ITERATOR$2] = function () {
      return {
        next: function () {
          return { done: ITERATION_SUPPORT = true };
        }
      };
    };
    exec(object);
  } catch (error) { /* empty */ }
  return ITERATION_SUPPORT;
};

var INCORRECT_ITERATION = !checkCorrectnessOfIteration(function (iterable) {
  // eslint-disable-next-line es/no-array-from -- required for testing
  Array.from(iterable);
});

// `Array.from` method
// https://tc39.es/ecma262/#sec-array.from
_export({ target: 'Array', stat: true, forced: INCORRECT_ITERATION }, {
  from: arrayFrom
});

var defineProperty$3 = objectDefineProperty.f;

var UNSCOPABLES = wellKnownSymbol('unscopables');
var ArrayPrototype$2 = Array.prototype;

// Array.prototype[@@unscopables]
// https://tc39.es/ecma262/#sec-array.prototype-@@unscopables
if (ArrayPrototype$2[UNSCOPABLES] === undefined) {
  defineProperty$3(ArrayPrototype$2, UNSCOPABLES, {
    configurable: true,
    value: objectCreate(null)
  });
}

// add a key to Array.prototype[@@unscopables]
var addToUnscopables = function (key) {
  ArrayPrototype$2[UNSCOPABLES][key] = true;
};

var $includes = arrayIncludes.includes;



// FF99+ bug
var BROKEN_ON_SPARSE = fails(function () {
  // eslint-disable-next-line es/no-array-prototype-includes -- detection
  return !Array(1).includes();
});

// Safari 26.4- bug
var BROKEN_ON_SPARSE_WITH_FROM_INDEX = fails(function () {
  // eslint-disable-next-line no-sparse-arrays, es/no-array-prototype-includes -- detection
  return [, 1].includes(undefined, 1);
});

// `Array.prototype.includes` method
// https://tc39.es/ecma262/#sec-array.prototype.includes
_export({ target: 'Array', proto: true, forced: BROKEN_ON_SPARSE || BROKEN_ON_SPARSE_WITH_FROM_INDEX }, {
  includes: function includes(el /* , fromIndex = 0 */) {
    return $includes(this, el, arguments.length > 1 ? arguments[1] : undefined);
  }
});

// https://tc39.es/ecma262/#sec-array.prototype-@@unscopables
addToUnscopables('includes');

var arrayMethodIsStrict = function (METHOD_NAME, argument) {
  var method = [][METHOD_NAME];
  return !!method && fails(function () {
    // eslint-disable-next-line no-useless-call -- required for testing
    method.call(null, argument || function () { return 1; }, 1);
  });
};

/* eslint-disable es/no-array-prototype-indexof -- required for testing */


var $indexOf = arrayIncludes.indexOf;


var nativeIndexOf = functionUncurryThisClause([].indexOf);

var NEGATIVE_ZERO = !!nativeIndexOf && 1 / nativeIndexOf([1], 1, -0) < 0;
var FORCED$2 = NEGATIVE_ZERO || !arrayMethodIsStrict('indexOf');

// `Array.prototype.indexOf` method
// https://tc39.es/ecma262/#sec-array.prototype.indexof
_export({ target: 'Array', proto: true, forced: FORCED$2 }, {
  indexOf: function indexOf(searchElement /* , fromIndex = 0 */) {
    var fromIndex = arguments.length > 1 ? arguments[1] : undefined;
    return NEGATIVE_ZERO
      // convert -0 to +0
      ? nativeIndexOf(this, searchElement, fromIndex) || 0
      : $indexOf(this, searchElement, fromIndex);
  }
});

var correctPrototypeGetter = !fails(function () {
  function F() { /* empty */ }
  F.prototype.constructor = null;
  // eslint-disable-next-line es/no-object-getprototypeof -- required for testing
  return Object.getPrototypeOf(new F()) !== F.prototype;
});

var IE_PROTO$1 = sharedKey('IE_PROTO');
var $Object$4 = Object;
var ObjectPrototype$1 = $Object$4.prototype;

// `Object.getPrototypeOf` method
// https://tc39.es/ecma262/#sec-object.getprototypeof
// eslint-disable-next-line es/no-object-getprototypeof -- safe
var objectGetPrototypeOf = correctPrototypeGetter ? $Object$4.getPrototypeOf : function (O) {
  var object = toObject(O);
  if (hasOwnProperty_1(object, IE_PROTO$1)) return object[IE_PROTO$1];
  var constructor = object.constructor;
  if (isCallable(constructor) && object instanceof constructor) {
    return constructor.prototype;
  } return object instanceof $Object$4 ? ObjectPrototype$1 : null;
};

var ITERATOR$3 = wellKnownSymbol('iterator');
var BUGGY_SAFARI_ITERATORS = false;

// `%IteratorPrototype%` object
// https://tc39.es/ecma262/#sec-%iteratorprototype%-object
var IteratorPrototype, PrototypeOfArrayIteratorPrototype, arrayIterator;

/* eslint-disable es/no-array-prototype-keys -- safe */
if ([].keys) {
  arrayIterator = [].keys();
  // Safari 8 has buggy iterators w/o `next`
  if (!('next' in arrayIterator)) BUGGY_SAFARI_ITERATORS = true;
  else {
    PrototypeOfArrayIteratorPrototype = objectGetPrototypeOf(objectGetPrototypeOf(arrayIterator));
    if (PrototypeOfArrayIteratorPrototype !== Object.prototype) IteratorPrototype = PrototypeOfArrayIteratorPrototype;
  }
}

var NEW_ITERATOR_PROTOTYPE = !isObject(IteratorPrototype) || fails(function () {
  var test = {};
  // FF44- legacy iterators case
  return IteratorPrototype[ITERATOR$3].call(test) !== test;
});

if (NEW_ITERATOR_PROTOTYPE) IteratorPrototype = {};

// `%IteratorPrototype%[@@iterator]()` method
// https://tc39.es/ecma262/#sec-%iteratorprototype%-@@iterator
if (!isCallable(IteratorPrototype[ITERATOR$3])) {
  defineBuiltIn(IteratorPrototype, ITERATOR$3, function () {
    return this;
  });
}

var iteratorsCore = {
  IteratorPrototype: IteratorPrototype,
  BUGGY_SAFARI_ITERATORS: BUGGY_SAFARI_ITERATORS
};

var IteratorPrototype$1 = iteratorsCore.IteratorPrototype;





var returnThis = function () { return this; };

var iteratorCreateConstructor = function (IteratorConstructor, NAME, next, ENUMERABLE_NEXT) {
  var TO_STRING_TAG = NAME + ' Iterator';
  IteratorConstructor.prototype = objectCreate(IteratorPrototype$1, { next: createPropertyDescriptor(+!ENUMERABLE_NEXT, next) });
  setToStringTag(IteratorConstructor, TO_STRING_TAG, false);
  iterators[TO_STRING_TAG] = returnThis;
  return IteratorConstructor;
};

var functionUncurryThisAccessor = function (object, key, method) {
  try {
    // eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
    return functionUncurryThis(aCallable(Object.getOwnPropertyDescriptor(object, key)[method]));
  } catch (error) { /* empty */ }
};

var isPossiblePrototype = function (argument) {
  return isObject(argument) || argument === null;
};

var $String$5 = String;
var $TypeError$a = TypeError;

var aPossiblePrototype = function (argument) {
  if (isPossiblePrototype(argument)) return argument;
  throw new $TypeError$a("Can't set " + $String$5(argument) + ' as a prototype');
};

/* eslint-disable no-proto -- safe */





// `Object.setPrototypeOf` method
// https://tc39.es/ecma262/#sec-object.setprototypeof
// Works with __proto__ only. Old v8 can't work with null proto objects.
// eslint-disable-next-line es/no-object-setprototypeof -- safe
var objectSetPrototypeOf = Object.setPrototypeOf || ('__proto__' in {} ? function () {
  var CORRECT_SETTER = false;
  var test = {};
  var setter;
  try {
    setter = functionUncurryThisAccessor(Object.prototype, '__proto__', 'set');
    setter(test, []);
    CORRECT_SETTER = test instanceof Array;
  } catch (error) { /* empty */ }
  return function setPrototypeOf(O, proto) {
    requireObjectCoercible(O);
    aPossiblePrototype(proto);
    if (!isObject(O)) return O;
    if (CORRECT_SETTER) setter(O, proto);
    else O.__proto__ = proto;
    return O;
  };
}() : undefined);

var PROPER_FUNCTION_NAME = functionName.PROPER;
var CONFIGURABLE_FUNCTION_NAME = functionName.CONFIGURABLE;
var IteratorPrototype$2 = iteratorsCore.IteratorPrototype;
var BUGGY_SAFARI_ITERATORS$1 = iteratorsCore.BUGGY_SAFARI_ITERATORS;
var ITERATOR$4 = wellKnownSymbol('iterator');
var KEYS = 'keys';
var VALUES = 'values';
var ENTRIES = 'entries';

var returnThis$1 = function () { return this; };

var iteratorDefine = function (Iterable, NAME, IteratorConstructor, next, DEFAULT, IS_SET, FORCED) {
  iteratorCreateConstructor(IteratorConstructor, NAME, next);

  var getIterationMethod = function (KIND) {
    if (KIND === DEFAULT && defaultIterator) return defaultIterator;
    if (!BUGGY_SAFARI_ITERATORS$1 && KIND && KIND in IterablePrototype) return IterablePrototype[KIND];

    switch (KIND) {
      case KEYS: return function keys() { return new IteratorConstructor(this, KIND); };
      case VALUES: return function values() { return new IteratorConstructor(this, KIND); };
      case ENTRIES: return function entries() { return new IteratorConstructor(this, KIND); };
    }

    return function () { return new IteratorConstructor(this); };
  };

  var TO_STRING_TAG = NAME + ' Iterator';
  var INCORRECT_VALUES_NAME = false;
  var IterablePrototype = Iterable.prototype;
  var nativeIterator = IterablePrototype[ITERATOR$4]
    || IterablePrototype['@@iterator']
    || DEFAULT && IterablePrototype[DEFAULT];
  var defaultIterator = !BUGGY_SAFARI_ITERATORS$1 && nativeIterator || getIterationMethod(DEFAULT);
  var anyNativeIterator = NAME === 'Array' ? IterablePrototype.entries || nativeIterator : nativeIterator;
  var CurrentIteratorPrototype, methods, KEY;

  // fix native
  if (anyNativeIterator) {
    CurrentIteratorPrototype = objectGetPrototypeOf(anyNativeIterator.call(new Iterable()));
    if (CurrentIteratorPrototype !== Object.prototype && CurrentIteratorPrototype.next) {
      if ( objectGetPrototypeOf(CurrentIteratorPrototype) !== IteratorPrototype$2) {
        if (objectSetPrototypeOf) {
          objectSetPrototypeOf(CurrentIteratorPrototype, IteratorPrototype$2);
        } else if (!isCallable(CurrentIteratorPrototype[ITERATOR$4])) {
          defineBuiltIn(CurrentIteratorPrototype, ITERATOR$4, returnThis$1);
        }
      }
      // Set @@toStringTag to native iterators
      setToStringTag(CurrentIteratorPrototype, TO_STRING_TAG, true);
    }
  }

  // fix Array.prototype.{ values, @@iterator }.name in V8 / FF
  if (PROPER_FUNCTION_NAME && DEFAULT === VALUES && nativeIterator && nativeIterator.name !== VALUES) {
    if ( CONFIGURABLE_FUNCTION_NAME) {
      createNonEnumerableProperty(IterablePrototype, 'name', VALUES);
    } else {
      INCORRECT_VALUES_NAME = true;
      defaultIterator = function values() { return functionCall(nativeIterator, this); };
    }
  }

  // export additional methods
  if (DEFAULT) {
    methods = {
      values: getIterationMethod(VALUES),
      keys: IS_SET ? defaultIterator : getIterationMethod(KEYS),
      entries: getIterationMethod(ENTRIES)
    };
    if (FORCED) for (KEY in methods) {
      if (BUGGY_SAFARI_ITERATORS$1 || INCORRECT_VALUES_NAME || !(KEY in IterablePrototype)) {
        defineBuiltIn(IterablePrototype, KEY, methods[KEY]);
      }
    } else _export({ target: NAME, proto: true, forced: BUGGY_SAFARI_ITERATORS$1 || INCORRECT_VALUES_NAME }, methods);
  }

  // define iterator
  if ( IterablePrototype[ITERATOR$4] !== defaultIterator) {
    defineBuiltIn(IterablePrototype, ITERATOR$4, defaultIterator, { name: DEFAULT });
  }
  iterators[NAME] = defaultIterator;

  return methods;
};

// `CreateIterResultObject` abstract operation
// https://tc39.es/ecma262/#sec-createiterresultobject
var createIterResultObject = function (value, done) {
  return { value: value, done: done };
};

var defineProperty$4 = objectDefineProperty.f;





var ARRAY_ITERATOR = 'Array Iterator';
var setInternalState$1 = internalState.set;
var getInternalState$2 = internalState.getterFor(ARRAY_ITERATOR);

// `Array.prototype.entries` method
// https://tc39.es/ecma262/#sec-array.prototype.entries
// `Array.prototype.keys` method
// https://tc39.es/ecma262/#sec-array.prototype.keys
// `Array.prototype.values` method
// https://tc39.es/ecma262/#sec-array.prototype.values
// `Array.prototype[@@iterator]` method
// https://tc39.es/ecma262/#sec-array.prototype-@@iterator
// `CreateArrayIterator` internal method
// https://tc39.es/ecma262/#sec-createarrayiterator
var es_array_iterator = iteratorDefine(Array, 'Array', function (iterated, kind) {
  setInternalState$1(this, {
    type: ARRAY_ITERATOR,
    target: toIndexedObject(iterated), // target
    index: 0,                          // next index
    kind: kind                         // kind
  });
// `%ArrayIteratorPrototype%.next` method
// https://tc39.es/ecma262/#sec-%arrayiteratorprototype%.next
}, function () {
  var state = getInternalState$2(this);
  var target = state.target;
  var index = state.index++;
  if (!target || index >= target.length) {
    state.target = null;
    return createIterResultObject(undefined, true);
  }
  switch (state.kind) {
    case 'keys': return createIterResultObject(index, false);
    case 'values': return createIterResultObject(target[index], false);
  } return createIterResultObject([index, target[index]], false);
}, 'values');

// argumentsList[@@iterator] is %ArrayProto_values%
// https://tc39.es/ecma262/#sec-createunmappedargumentsobject
// https://tc39.es/ecma262/#sec-createmappedargumentsobject
var values = iterators.Arguments = iterators.Array;

// https://tc39.es/ecma262/#sec-array.prototype-@@unscopables
addToUnscopables('keys');
addToUnscopables('values');
addToUnscopables('entries');

// V8 ~ Chrome 45- bug
if ( descriptors && values.name !== 'values') try {
  defineProperty$4(values, 'name', { value: 'values' });
} catch (error) { /* empty */ }

var HAS_SPECIES_SUPPORT = arrayMethodHasSpeciesSupport('slice');

var SPECIES$2 = wellKnownSymbol('species');
var $Array$2 = Array;
var max$1 = Math.max;

// `Array.prototype.slice` method
// https://tc39.es/ecma262/#sec-array.prototype.slice
// fallback for not array-like ES3 strings and DOM objects
_export({ target: 'Array', proto: true, forced: !HAS_SPECIES_SUPPORT }, {
  slice: function slice(start, end) {
    var O = toIndexedObject(this);
    var length = lengthOfArrayLike(O);
    var k = toAbsoluteIndex(start, length);
    var fin = toAbsoluteIndex(end === undefined ? length : end, length);
    // inline `ArraySpeciesCreate` for usage native `Array#slice` where it's possible
    var Constructor, result, n;
    if (isArray(O)) {
      Constructor = O.constructor;
      // cross-realm fallback
      if (isConstructor(Constructor) && (Constructor === $Array$2 || isArray(Constructor.prototype))) {
        Constructor = undefined;
      } else if (isObject(Constructor)) {
        Constructor = Constructor[SPECIES$2];
        if (Constructor === null) Constructor = undefined;
      }
      if (Constructor === $Array$2 || Constructor === undefined) {
        return arraySlice(O, k, fin);
      }
    }
    result = new (Constructor === undefined ? $Array$2 : Constructor)(max$1(fin - k, 0));
    for (n = 0; k < fin; k++, n++) if (k in O) createProperty(result, n, O[k]);
    arraySetLength(result, n);
    return result;
  }
});

var $TypeError$b = TypeError;

var deletePropertyOrThrow = function (O, P) {
  if (!delete O[P]) throw new $TypeError$b('Cannot delete property ' + tryToString(P) + ' of ' + tryToString(O));
};

var HAS_SPECIES_SUPPORT$1 = arrayMethodHasSpeciesSupport('splice');

var max$2 = Math.max;
var min$2 = Math.min;

// `Array.prototype.splice` method
// https://tc39.es/ecma262/#sec-array.prototype.splice
// with adding support of @@species
_export({ target: 'Array', proto: true, forced: !HAS_SPECIES_SUPPORT$1 }, {
  splice: function splice(start, deleteCount /* , ...items */) {
    var O = toObject(this);
    var len = lengthOfArrayLike(O);
    var actualStart = toAbsoluteIndex(start, len);
    var argumentsLength = arguments.length;
    var insertCount, actualDeleteCount, A, k, from, to;
    if (argumentsLength === 0) {
      insertCount = actualDeleteCount = 0;
    } else if (argumentsLength === 1) {
      insertCount = 0;
      actualDeleteCount = len - actualStart;
    } else {
      insertCount = argumentsLength - 2;
      actualDeleteCount = min$2(max$2(toIntegerOrInfinity(deleteCount), 0), len - actualStart);
    }
    doesNotExceedSafeInteger(len + insertCount - actualDeleteCount);
    A = arraySpeciesCreate(O, actualDeleteCount);
    for (k = 0; k < actualDeleteCount; k++) {
      from = actualStart + k;
      if (from in O) createProperty(A, k, O[from]);
    }
    arraySetLength(A, actualDeleteCount);
    if (insertCount < actualDeleteCount) {
      for (k = actualStart; k < len - actualDeleteCount; k++) {
        from = k + actualDeleteCount;
        to = k + insertCount;
        if (from in O) O[to] = O[from];
        else deletePropertyOrThrow(O, to);
      }
      for (k = len; k > len - actualDeleteCount + insertCount; k--) deletePropertyOrThrow(O, k - 1);
    } else if (insertCount > actualDeleteCount) {
      for (k = len - actualDeleteCount; k > actualStart; k--) {
        from = k + actualDeleteCount - 1;
        to = k + insertCount - 1;
        if (from in O) O[to] = O[from];
        else deletePropertyOrThrow(O, to);
      }
    }
    for (k = 0; k < insertCount; k++) {
      O[k + actualStart] = arguments[k + 2];
    }
    arraySetLength(O, len - actualDeleteCount + insertCount);
    return A;
  }
});

var FUNCTION_NAME_EXISTS = functionName.EXISTS;



var FunctionPrototype$2 = Function.prototype;
var functionToString$1 = functionUncurryThis(FunctionPrototype$2.toString);
var nameRE = /function\b(?:\s|\/\*[\S\s]*?\*\/|\/\/[^\n\r]*[\n\r]+)*([^\s(/]*)/;
var regExpExec = functionUncurryThis(nameRE.exec);
var NAME = 'name';

// Function instances `.name` property
// https://tc39.es/ecma262/#sec-function-instances-name
if (descriptors && !FUNCTION_NAME_EXISTS) {
  defineBuiltInAccessor(FunctionPrototype$2, NAME, {
    configurable: true,
    get: function () {
      try {
        return regExpExec(nameRE, functionToString$1(this))[1];
      } catch (error) {
        return '';
      }
    }
  });
}

// `Object.prototype.toString` method implementation
// https://tc39.es/ecma262/#sec-object.prototype.tostring
var objectToString = toStringTagSupport ? {}.toString : function toString() {
  return '[object ' + classof(this) + ']';
};

// `Object.prototype.toString` method
// https://tc39.es/ecma262/#sec-object.prototype.tostring
if (!toStringTagSupport) {
  defineBuiltIn(Object.prototype, 'toString', objectToString, { unsafe: true });
}

// `RegExp.prototype.flags` getter implementation
// https://tc39.es/ecma262/#sec-get-regexp.prototype.flags
var regexpFlags = function () {
  var that = anObject(this);
  var result = '';
  if (that.hasIndices) result += 'd';
  if (that.global) result += 'g';
  if (that.ignoreCase) result += 'i';
  if (that.multiline) result += 'm';
  if (that.dotAll) result += 's';
  if (that.unicode) result += 'u';
  if (that.unicodeSets) result += 'v';
  if (that.sticky) result += 'y';
  return result;
};

// babel-minify and Closure Compiler transpiles RegExp('a', 'y') -> /a/y and it causes SyntaxError
var $RegExp = globalThis_1.RegExp;

var UNSUPPORTED_Y = fails(function () {
  var re = $RegExp('a', 'y');
  re.lastIndex = 2;
  return re.exec('abcd') !== null;
});

// UC Browser bug
// https://github.com/zloirock/core-js/issues/1008
var MISSED_STICKY = UNSUPPORTED_Y || fails(function () {
  return !$RegExp('a', 'y').sticky;
});

var BROKEN_CARET = UNSUPPORTED_Y || fails(function () {
  // https://bugzilla.mozilla.org/show_bug.cgi?id=773687
  var re = $RegExp('^r', 'gy');
  re.lastIndex = 2;
  return re.exec('str') !== null;
});

var regexpStickyHelpers = {
  BROKEN_CARET: BROKEN_CARET,
  MISSED_STICKY: MISSED_STICKY,
  UNSUPPORTED_Y: UNSUPPORTED_Y
};

// babel-minify and Closure Compiler transpiles RegExp('.', 's') -> /./s and it causes SyntaxError
var $RegExp$1 = globalThis_1.RegExp;

var regexpUnsupportedDotAll = fails(function () {
  var re = $RegExp$1('.', 's');
  return !(re.dotAll && re.test('\n') && re.flags === 's');
});

// babel-minify and Closure Compiler transpiles RegExp('(?<a>b)', 'g') -> /(?<a>b)/g and it causes SyntaxError
var $RegExp$2 = globalThis_1.RegExp;

var regexpUnsupportedNcg = fails(function () {
  var re = $RegExp$2('(?<a>b)', 'g');
  return re.exec('b').groups.a !== 'b' ||
    'b'.replace(re, '$<a>c') !== 'bc';
});

/* eslint-disable regexp/no-empty-capturing-group, regexp/no-empty-group, regexp/no-lazy-ends -- testing */
/* eslint-disable regexp/no-useless-quantifier -- testing */







var getInternalState$3 = internalState.get;



var nativeReplace = shared('native-string-replace', String.prototype.replace);
var nativeExec = RegExp.prototype.exec;
var patchedExec = nativeExec;
var charAt$1 = functionUncurryThis(''.charAt);
var indexOf$1 = functionUncurryThis(''.indexOf);
var replace$2 = functionUncurryThis(''.replace);
var stringSlice$2 = functionUncurryThis(''.slice);

var UPDATES_LAST_INDEX_WRONG = (function () {
  var re1 = /a/;
  var re2 = /b*/g;
  functionCall(nativeExec, re1, 'a');
  functionCall(nativeExec, re2, 'a');
  return re1.lastIndex !== 0 || re2.lastIndex !== 0;
})();

var UNSUPPORTED_Y$1 = regexpStickyHelpers.BROKEN_CARET;

// nonparticipating capturing group, copied from es5-shim's String#split patch.
var NPCG_INCLUDED = /()??/.exec('')[1] !== undefined;

var PATCH = UPDATES_LAST_INDEX_WRONG || NPCG_INCLUDED || UNSUPPORTED_Y$1 || regexpUnsupportedDotAll || regexpUnsupportedNcg;

var setGroups = function (re, groups) {
  var object = re.groups = objectCreate(null);
  for (var i = 0; i < groups.length; i++) {
    var group = groups[i];
    object[group[0]] = re[group[1]];
  }
};

if (PATCH) {
  patchedExec = function exec(string) {
    var re = this;
    var state = getInternalState$3(re);
    var str = toString_1(string);
    var raw = state.raw;
    var result, reCopy, lastIndex;

    if (raw) {
      raw.lastIndex = re.lastIndex;
      result = functionCall(patchedExec, raw, str);
      re.lastIndex = raw.lastIndex;

      if (result && state.groups) setGroups(result, state.groups);

      return result;
    }

    var groups = state.groups;
    var sticky = UNSUPPORTED_Y$1 && re.sticky;
    var flags = functionCall(regexpFlags, re);
    var source = re.source;
    var charsAdded = 0;
    var strCopy = str;

    if (sticky) {
      flags = replace$2(flags, 'y', '');
      if (indexOf$1(flags, 'g') === -1) {
        flags += 'g';
      }

      strCopy = stringSlice$2(str, re.lastIndex);
      // Support anchored sticky behavior.
      var prevChar = re.lastIndex > 0 && charAt$1(str, re.lastIndex - 1);
      if (re.lastIndex > 0 &&
        (!re.multiline || re.multiline && prevChar !== '\n' && prevChar !== '\r' && prevChar !== '\u2028' && prevChar !== '\u2029')) {
        source = '(?: (?:' + source + '))';
        strCopy = ' ' + strCopy;
        charsAdded++;
      }
      // ^(? + rx + ) is needed, in combination with some str slicing, to
      // simulate the 'y' flag.
      reCopy = new RegExp('^(?:' + source + ')', flags);
    }

    if (NPCG_INCLUDED) {
      reCopy = new RegExp('^' + source + '$(?!\\s)', flags);
    }
    if (UPDATES_LAST_INDEX_WRONG) lastIndex = re.lastIndex;

    var match = functionCall(nativeExec, sticky ? reCopy : re, strCopy);

    if (sticky) {
      if (match) {
        match.input = str;
        match[0] = stringSlice$2(match[0], charsAdded);
        match.index = re.lastIndex;
        re.lastIndex += match[0].length;
      } else re.lastIndex = 0;
    } else if (UPDATES_LAST_INDEX_WRONG && match) {
      re.lastIndex = re.global ? match.index + match[0].length : lastIndex;
    }
    if (NPCG_INCLUDED && match && match.length > 1) {
      // Fix browsers whose `exec` methods don't consistently return `undefined`
      // for NPCG, like IE8. NOTE: This doesn't work for /(.?)?/
      functionCall(nativeReplace, match[0], reCopy, function () {
        for (var i = 1; i < arguments.length - 2; i++) {
          if (arguments[i] === undefined) match[i] = undefined;
        }
      });
    }

    if (match && groups) setGroups(match, groups);

    return match;
  };
}

var regexpExec = patchedExec;

// `RegExp.prototype.exec` method
// https://tc39.es/ecma262/#sec-regexp.prototype.exec
_export({ target: 'RegExp', proto: true, forced: /./.exec !== regexpExec }, {
  exec: regexpExec
});

// babel-minify and Closure Compiler transpiles RegExp('.', 'd') -> /./d and it causes SyntaxError
var RegExp$1 = globalThis_1.RegExp;

var FLAGS_GETTER_IS_CORRECT = !fails(function () {
  var INDICES_SUPPORT = true;
  try {
    RegExp$1('.', 'd');
  } catch (error) {
    INDICES_SUPPORT = false;
  }

  var O = {};
  // modern V8 bug
  var calls = '';
  var expected = INDICES_SUPPORT ? 'dgimsy' : 'gimsy';

  var addGetter = function (key, chr) {
    // eslint-disable-next-line es/no-object-defineproperty -- safe
    Object.defineProperty(O, key, { get: function () {
      calls += chr;
      return true;
    } });
  };

  var pairs = {
    dotAll: 's',
    global: 'g',
    ignoreCase: 'i',
    multiline: 'm',
    sticky: 'y'
  };

  if (INDICES_SUPPORT) pairs.hasIndices = 'd';

  for (var key in pairs) addGetter(key, pairs[key]);

  // eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
  var result = Object.getOwnPropertyDescriptor(RegExp$1.prototype, 'flags').get.call(O);

  return result !== expected || calls !== expected;
});

var regexpFlagsDetection = { correct: FLAGS_GETTER_IS_CORRECT };

var RegExpPrototype = RegExp.prototype;

var regexpGetFlags = regexpFlagsDetection.correct ? function (it) {
  return it.flags;
} : function (it) {
  return (!regexpFlagsDetection.correct && objectIsPrototypeOf(RegExpPrototype, it) && !hasOwnProperty_1(it, 'flags'))
    ? functionCall(regexpFlags, it)
    : it.flags;
};

var PROPER_FUNCTION_NAME$1 = functionName.PROPER;






var TO_STRING = 'toString';
var RegExpPrototype$1 = RegExp.prototype;
var nativeToString = RegExpPrototype$1[TO_STRING];

var NOT_GENERIC = fails(function () { return nativeToString.call({ source: 'a', flags: 'b' }) !== '/a/b'; });
// FF44- RegExp#toString has a wrong name
var INCORRECT_NAME = PROPER_FUNCTION_NAME$1 && nativeToString.name !== TO_STRING;

// `RegExp.prototype.toString` method
// https://tc39.es/ecma262/#sec-regexp.prototype.tostring
if (NOT_GENERIC || INCORRECT_NAME) {
  defineBuiltIn(RegExpPrototype$1, TO_STRING, function toString() {
    var R = anObject(this);
    var pattern = toString_1(R.source);
    var flags = toString_1(regexpGetFlags(R));
    return '/' + pattern + '/' + flags;
  }, { unsafe: true });
}

var MATCH = wellKnownSymbol('match');

// `IsRegExp` abstract operation
// https://tc39.es/ecma262/#sec-isregexp
var isRegexp = function (it) {
  var isRegExp;
  return isObject(it) && ((isRegExp = it[MATCH]) !== undefined ? !!isRegExp : classofRaw(it) === 'RegExp');
};

var $TypeError$c = TypeError;

var notARegexp = function (it) {
  if (isRegexp(it)) {
    throw new $TypeError$c("The method doesn't accept regular expressions");
  } return it;
};

var MATCH$1 = wellKnownSymbol('match');

var correctIsRegexpLogic = function (METHOD_NAME) {
  var regexp = /./;
  try {
    '/./'[METHOD_NAME](regexp);
  } catch (error1) {
    try {
      regexp[MATCH$1] = false;
      return '/./'[METHOD_NAME](regexp);
    } catch (error2) { /* empty */ }
  } return false;
};

var stringIndexOf = functionUncurryThis(''.indexOf);

// `String.prototype.includes` method
// https://tc39.es/ecma262/#sec-string.prototype.includes
_export({ target: 'String', proto: true, forced: !correctIsRegexpLogic('includes') }, {
  includes: function includes(searchString /* , position = 0 */) {
    return !!~stringIndexOf(
      toString_1(requireObjectCoercible(this)),
      toString_1(notARegexp(searchString)),
      arguments.length > 1 ? arguments[1] : undefined
    );
  }
});

var charAt$2 = functionUncurryThis(''.charAt);
var charCodeAt$1 = functionUncurryThis(''.charCodeAt);
var stringSlice$3 = functionUncurryThis(''.slice);

var createMethod$2 = function (CONVERT_TO_STRING) {
  return function ($this, pos) {
    var S = toString_1(requireObjectCoercible($this));
    var position = toIntegerOrInfinity(pos);
    var size = S.length;
    var first, second;
    if (position < 0 || position >= size) return CONVERT_TO_STRING ? '' : undefined;
    first = charCodeAt$1(S, position);
    return first < 0xD800 || first > 0xDBFF || position + 1 === size
      || (second = charCodeAt$1(S, position + 1)) < 0xDC00 || second > 0xDFFF
        ? CONVERT_TO_STRING
          ? charAt$2(S, position)
          : first
        : CONVERT_TO_STRING
          ? stringSlice$3(S, position, position + 2)
          : (first - 0xD800 << 10) + (second - 0xDC00) + 0x10000;
  };
};

var stringMultibyte = {
  // `String.prototype.codePointAt` method
  // https://tc39.es/ecma262/#sec-string.prototype.codepointat
  codeAt: createMethod$2(false),
  // `String.prototype.at` method
  // https://github.com/mathiasbynens/String.prototype.at
  charAt: createMethod$2(true)
};

var charAt$3 = stringMultibyte.charAt;





var STRING_ITERATOR = 'String Iterator';
var setInternalState$2 = internalState.set;
var getInternalState$4 = internalState.getterFor(STRING_ITERATOR);

// `String.prototype[@@iterator]` method
// https://tc39.es/ecma262/#sec-string.prototype-@@iterator
iteratorDefine(String, 'String', function (iterated) {
  setInternalState$2(this, {
    type: STRING_ITERATOR,
    string: toString_1(iterated),
    index: 0
  });
// `%StringIteratorPrototype%.next` method
// https://tc39.es/ecma262/#sec-%stringiteratorprototype%.next
}, function next() {
  var state = getInternalState$4(this);
  var string = state.string;
  var index = state.index;
  var point;
  if (index >= string.length) return createIterResultObject(undefined, true);
  point = charAt$3(string, index);
  state.index += point.length;
  return createIterResultObject(point, false);
});

// iterable DOM collections
// flag - `iterable` interface - 'entries', 'keys', 'values', 'forEach' methods
var domIterables = {
  CSSRuleList: 0,
  CSSStyleDeclaration: 0,
  CSSValueList: 0,
  ClientRectList: 0,
  DOMRectList: 0,
  DOMStringList: 0,
  DOMTokenList: 1,
  DataTransferItemList: 0,
  FileList: 0,
  HTMLAllCollection: 0,
  HTMLCollection: 0,
  HTMLFormElement: 0,
  HTMLSelectElement: 0,
  MediaList: 0,
  MimeTypeArray: 0,
  NamedNodeMap: 0,
  NodeList: 1,
  PaintRequestList: 0,
  Plugin: 0,
  PluginArray: 0,
  SVGLengthList: 0,
  SVGNumberList: 0,
  SVGPathSegList: 0,
  SVGPointList: 0,
  SVGStringList: 0,
  SVGTransformList: 0,
  SourceBufferList: 0,
  StyleSheetList: 0,
  TextTrackCueList: 0,
  TextTrackList: 0,
  TouchList: 0
};

// in old WebKit versions, `element.classList` is not an instance of global `DOMTokenList`


var classList = documentCreateElement('span').classList;
var DOMTokenListPrototype = classList && classList.constructor && classList.constructor.prototype;

var domTokenListPrototype = DOMTokenListPrototype === Object.prototype ? undefined : DOMTokenListPrototype;

var $forEach$1 = arrayIteration.forEach;


var STRICT_METHOD = arrayMethodIsStrict('forEach');

// `Array.prototype.forEach` method implementation
// https://tc39.es/ecma262/#sec-array.prototype.foreach
var arrayForEach = !STRICT_METHOD ? function forEach(callbackfn /* , thisArg */) {
  return $forEach$1(this, callbackfn, arguments.length > 1 ? arguments[1] : undefined);
// eslint-disable-next-line es/no-array-prototype-foreach -- safe
} : [].forEach;

var handlePrototype = function (CollectionPrototype) {
  // some Chrome versions have non-configurable methods on DOMTokenList
  if (CollectionPrototype && CollectionPrototype.forEach !== arrayForEach) try {
    createNonEnumerableProperty(CollectionPrototype, 'forEach', arrayForEach);
  } catch (error) {
    CollectionPrototype.forEach = arrayForEach;
  }
};

for (var COLLECTION_NAME in domIterables) {
  if (domIterables[COLLECTION_NAME]) {
    handlePrototype(globalThis_1[COLLECTION_NAME] && globalThis_1[COLLECTION_NAME].prototype);
  }
}

handlePrototype(domTokenListPrototype);

var ITERATOR$5 = wellKnownSymbol('iterator');
var ArrayValues = es_array_iterator.values;

var handlePrototype$1 = function (CollectionPrototype, COLLECTION_NAME) {
  if (CollectionPrototype) {
    // some Chrome versions have non-configurable methods on DOMTokenList
    if (CollectionPrototype[ITERATOR$5] !== ArrayValues) try {
      createNonEnumerableProperty(CollectionPrototype, ITERATOR$5, ArrayValues);
    } catch (error) {
      CollectionPrototype[ITERATOR$5] = ArrayValues;
    }
    setToStringTag(CollectionPrototype, COLLECTION_NAME, true);
    if (domIterables[COLLECTION_NAME]) for (var METHOD_NAME in es_array_iterator) {
      // some Chrome versions have non-configurable methods on DOMTokenList
      if (CollectionPrototype[METHOD_NAME] !== es_array_iterator[METHOD_NAME]) try {
        createNonEnumerableProperty(CollectionPrototype, METHOD_NAME, es_array_iterator[METHOD_NAME]);
      } catch (error) {
        CollectionPrototype[METHOD_NAME] = es_array_iterator[METHOD_NAME];
      }
    }
  }
};

for (var COLLECTION_NAME$1 in domIterables) {
  handlePrototype$1(globalThis_1[COLLECTION_NAME$1] && globalThis_1[COLLECTION_NAME$1].prototype, COLLECTION_NAME$1);
}

handlePrototype$1(domTokenListPrototype, 'DOMTokenList');

(window["webpackJsonp"]=window["webpackJsonp"]||[]).push([["edit_permission"],{

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=script&lang=js":(
/*!****************************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib??ref--4-0!./node_modules/vue-loader/lib??vue-loader-options!./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=script&lang=js ***!
  \****************************************************************************************************************************************************************************************************/
/*! exports provided: default */
/***/function _node_modules_babelLoader_lib_indexJs_node_modules_vueLoader_lib_indexJs_resources_src_views_app_pages_settings_permissions_Edit_permissionVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var nprogress__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! nprogress */"./node_modules/nprogress/nprogress.js");
/* harmony import */var nprogress__WEBPACK_IMPORTED_MODULE_0___default=/*#__PURE__*/__webpack_require__.n(nprogress__WEBPACK_IMPORTED_MODULE_0__);
function _slicedToArray(r,e){return _arrayWithHoles(r)||_iterableToArrayLimit(r,e)||_unsupportedIterableToArray(r,e)||_nonIterableRest();}
function _nonIterableRest(){throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method.");}
function _unsupportedIterableToArray(r,a){if(r){if("string"==typeof r)return _arrayLikeToArray(r,a);var t={}.toString.call(r).slice(8,-1);return "Object"===t&&r.constructor&&(t=r.constructor.name),"Map"===t||"Set"===t?Array.from(r):"Arguments"===t||/^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t)?_arrayLikeToArray(r,a):void 0;}}
function _arrayLikeToArray(r,a){(null==a||a>r.length)&&(a=r.length);for(var e=0,n=Array(a);e<a;e++)n[e]=r[e];return n;}
function _iterableToArrayLimit(r,l){var t=null==r?null:"undefined"!=typeof Symbol&&r[Symbol.iterator]||r["@@iterator"];if(null!=t){var e,n,i,u,a=[],f=!0,o=!1;try{if(i=(t=t.call(r)).next,0===l){if(Object(t)!==t)return;f=!1;}else for(;!(f=(e=i.call(t)).done)&&(a.push(e.value),a.length!==l);f=!0);}catch(r){o=!0,n=r;}finally{try{if(!f&&null!=t["return"]&&(u=t["return"](),Object(u)!==u))return;}finally{if(o)throw n;}}return a;}}
function _arrayWithHoles(r){if(Array.isArray(r))return r;}

/* harmony default export */__webpack_exports__["default"]={
metaInfo:{
title:"Edit Permissions"
},
data:function data(){
return {
isLoading:true,
SubmitProcessing:false,
permissions:[],
role:{
name:"",
description:""
}
};
},
methods:{
addExtraPermissionControls:function addExtraPermissionControls(){
var _this=this;
if(this.isLoading||document.getElementById("extra-permissions-card")){
return;
}
var row=this.$el.querySelector(".row.mt-4");
if(!row){
return;
}
var groups=[{
title:"ميزات جديدة",
items:[["employee_purchases_view","مشتريات الموظفين - عرض"],["employee_purchases_add","مشتريات الموظفين - إضافة"],["employee_purchases_edit","مشتريات الموظفين - تعديل"],["employee_purchases_delete","مشتريات الموظفين - حذف"],["employee_purchases_approve","مشتريات الموظفين - اعتماد"],["employee_purchases_report","تقرير مشتريات الموظفين"],["employee_wages_admin","أجور الموظفات"],["cashier_discrepancies_admin","خلل الكاشير"],["cash_additions_admin","إضافة كاش"],["reservation_deposits_admin","العربونات"],["reservations_admin","الحجوزات"],["turkey_shipments_admin","شحن تركيا"],["china_containers_admin","شحن الصين"],["jordan_shipments_admin","شحن الأردن"],["mobile_control_admin","التحكم بالموبايل"]]
}];
var col=document.createElement("div");
col.className="col-md-4";
col.id="extra-permissions-card";
col.innerHTML="\n                    <div class=\"card ul-card__border-radius\">\n                        <header class=\"card-header p-1\" style=\"background:#000;border-color:#000;\">\n                            <button type=\"button\" class=\"btn btn-block card-title mb-0\" style=\"background:#000;color:#fff;border:0;font-weight:700;\">".concat(groups[0].title,"</button>\n                        </header>\n                        <div class=\"collapse show\">\n                            <div class=\"card-body\">\n                                <div class=\"card-text\">\n                                    <div class=\"row extra-permissions-items\"></div>\n                                </div>\n                            </div>\n                        </div>\n                    </div>");
var items=col.querySelector(".extra-permissions-items");
groups[0].items.forEach(function(_ref){
var _ref2=_slicedToArray(_ref,2),
value=_ref2[0],
label=_ref2[1];
var item=document.createElement("div");
item.className="col-md-12";
item.innerHTML="\n                        <label class=\"checkbox checkbox-outline-primary\">\n                            <input type=\"checkbox\" value=\"".concat(value,"\">\n                            <span>").concat(label,"</span>\n                            <span class=\"checkmark\"></span>\n                        </label>");
var checkbox=item.querySelector("input");
checkbox.checked=_this.permissions.includes(value);
checkbox.addEventListener("change",function(){
var index=_this.permissions.indexOf(value);
if(checkbox.checked&&index===-1){
_this.permissions.push(value);
}else if(!checkbox.checked&&index!==-1){
_this.permissions.splice(index,1);
}
});
items.appendChild(item);
});
row.appendChild(col);
},
//------------- Submit Validation Update Permissions
Submit_Permission:function Submit_Permission(){
var _this2=this;
this.$refs.Edit_Permission.validate().then(function(success){
if(!success){
_this2.makeToast("danger",_this2.$t("Please_fill_the_form_correctly"),_this2.$t("Failed"));
}else {
_this2.Update_Permission();
}
});
},
//---Validate State Fields
getValidationState:function getValidationState(_ref3){
var dirty=_ref3.dirty,
validated=_ref3.validated,
_ref3$valid=_ref3.valid,
valid=_ref3$valid===void 0?null:_ref3$valid;
return dirty||validated?valid:null;
},
//------ Toast
makeToast:function makeToast(variant,msg,title){
this.$root.$bvToast.toast(msg,{
title:title,
variant:variant,
solid:true
});
},
//------------------------ Update Permissions -------------------\\
Update_Permission:function Update_Permission(){
var _this3=this;
this.SubmitProcessing=true;
nprogress__WEBPACK_IMPORTED_MODULE_0___default.a.start();
nprogress__WEBPACK_IMPORTED_MODULE_0___default.a.set(0.1);
var id=this.$route.params.id;
axios.put("roles/".concat(id),{
role:this.role,
permissions:this.permissions
}).then(function(response){
_this3.SubmitProcessing=false;
nprogress__WEBPACK_IMPORTED_MODULE_0___default.a.done();
_this3.makeToast("success",_this3.$t("Update.TitleRole"),_this3.$t("Success"));
_this3.$router.push({
name:"groupPermission"
});
_this3.$store.dispatch("refreshUserPermissions");
})["catch"](function(error){
_this3.SubmitProcessing=false;
nprogress__WEBPACK_IMPORTED_MODULE_0___default.a.done();
_this3.makeToast("danger",_this3.$t("InvalidData"),_this3.$t("Failed"));
});
},
//---------------------------------------Get Elements Permission Edit ------------------------------\\
GetElements:function GetElements(){
var _this4=this;
var id=this.$route.params.id;
axios.get("roles/".concat(id,"/edit")).then(function(response){
_this4.role=response.data.role;
_this4.permissions=response.data.permissions;
_this4.isLoading=false;
})["catch"](function(response){
setTimeout(function(){
_this4.isLoading=false;
},500);
});
}
},
//end Methods

created:function created(){
this.GetElements();
},
updated:function updated(){
this.addExtraPermissionControls();
}
};

/***/}),

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=template&id=49bd216a":(
/*!**************************************************************************************************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib??ref--4-0!./node_modules/vue-loader/lib/loaders/templateLoader.js??ref--6!./node_modules/vue-loader/lib??vue-loader-options!./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=template&id=49bd216a ***!
  \**************************************************************************************************************************************************************************************************************************************************************************/
/*! exports provided: render, staticRenderFns */
/***/function _node_modules_babelLoader_lib_indexJs_node_modules_vueLoader_lib_loaders_templateLoaderJs_node_modules_vueLoader_lib_indexJs_resources_src_views_app_pages_settings_permissions_Edit_permissionVueVueTypeTemplateId49bd216a(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"render",function(){return render;});
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return staticRenderFns;});
var render=function render(){var _vm=this,_c=_vm._self._c;return _c("div",{staticClass:"main-content"},[_c("breadcumb",{attrs:{page:_vm.$t("Edit_Permission"),folder:_vm.$t("Settings")}}),_vm._v(" "),_vm.isLoading?_c("div",{staticClass:"loading_page spinner spinner-primary mr-3"}):_vm._e(),_vm._v(" "),!_vm.isLoading?_c("validation-observer",{ref:"Edit_Permission"},[_c("b-form",{on:{submit:function submit($event){$event.preventDefault();return _vm.Submit_Permission.apply(null,arguments);}}},[_c("b-row",[_c("b-col",{attrs:{lg:"12",md:"12",sm:"12"}},[_c("b-card",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("validation-provider",{attrs:{name:"Role name",rules:{required:true}},scopedSlots:_vm._u([{key:"default",fn:function fn(validationContext){return [_c("b-form-group",{attrs:{label:_vm.$t("RoleName")}},[_c("b-form-input",{attrs:{placeholder:_vm.$t("Enter_Role_Name"),state:_vm.getValidationState(validationContext),"aria-describedby":"Role-feedback"},model:{value:_vm.role.name,callback:function callback($$v){_vm.$set(_vm.role,"name",$$v);},expression:"role.name"}}),_vm._v(" "),_c("b-form-invalid-feedback",{attrs:{id:"Role-feedback"}},[_vm._v(_vm._s(validationContext.errors[0])+"\n                                        ")])],1)];}}],null,false,1841301240)})],1),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("b-form-group",{attrs:{label:_vm.$t("RoleDescription")}},[_c("b-form-input",{attrs:{placeholder:_vm.$t("Enter_Role_Description")},model:{value:_vm.role.description,callback:function callback($$v){_vm.$set(_vm.role,"description",$$v);},expression:"role.description"}})],1)],1)],1),_vm._v(" "),_c("b-row",{staticClass:"mt-4"},[_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-UserManagement",modifiers:{"panel-UserManagement":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("UserManagement"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-UserManagement ",visible:true,accordion:"my-accordion1",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"users_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"users_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="users_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"users_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"users_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="users_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"users_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"users_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="users_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"users_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"users_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="users_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"record_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"record_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="record_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("ShowAll")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Permissions",modifiers:{"panel-Permissions":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("UserPermissions"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Permissions ",visible:true,accordion:"my-accordion2",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"permissions_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"permissions_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="permissions_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"permissions_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"permissions_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="permissions_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"permissions_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"permissions_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="permissions_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"permissions_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"permissions_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="permissions_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Products",modifiers:{"panel-Products":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("Products"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Products",visible:true,accordion:"my-accordion3",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"products_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"products_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="products_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"products_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"products_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="products_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"products_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"products_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="products_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"products_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"products_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="products_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"barcode_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"barcode_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="barcode_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Barcode")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"product_import"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"product_import")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="product_import",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("import_products")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Adjustment",modifiers:{"panel-Adjustment":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("StockAdjustement"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Adjustment",visible:true,accordion:"my-accordion4",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"adjustment_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"adjustment_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="adjustment_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"adjustment_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"adjustment_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="adjustment_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"adjustment_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"adjustment_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="adjustment_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"adjustment_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"adjustment_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="adjustment_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Transfer",modifiers:{"panel-Transfer":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("StockTransfers"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Transfer",visible:true,accordion:"my-accordion5",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"transfer_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"transfer_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="transfer_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"transfer_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"transfer_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="transfer_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"transfer_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"transfer_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="transfer_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"transfer_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"transfer_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="transfer_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Expense",modifiers:{"panel-Expense":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("Expenses"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Expense",visible:true,accordion:"my-accordion6",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"expense_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"expense_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="expense_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"expense_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"expense_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="expense_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"expense_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"expense_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="expense_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"expense_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"expense_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="expense_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Take",modifiers:{"panel-Take":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("Takes"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Take",visible:true,accordion:"my-accordion19",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"take_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"take_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="take_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"take_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"take_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="take_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"take_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"take_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="take_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"take_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"take_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="take_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Sales",modifiers:{"panel-Sales":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("Sales"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Sales",visible:true,accordion:"my-accordion7",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Sales_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Sales_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Sales_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Sales_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Sales_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Sales_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Sales_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Sales_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Sales_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Sales_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Sales_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Sales_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Pos_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Pos_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Pos_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("pointofsales")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Purchases",modifiers:{"panel-Purchases":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("Purchases"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Purchases",visible:true,accordion:"my-accordion8",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Purchases_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Purchases_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Purchases_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Purchases_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Purchases_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Purchases_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Purchases_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Purchases_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Purchases_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Purchases_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Purchases_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Purchases_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Quotations",modifiers:{"panel-Quotations":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("Quotations"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Quotations",visible:true,accordion:"my-accordion9",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Quotations_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Quotations_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Quotations_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Quotations_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Quotations_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Quotations_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Quotations_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Quotations_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Quotations_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Quotations_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Quotations_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Quotations_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Return-Sale",modifiers:{"panel-Return-Sale":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("SalesReturn"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Return-Sale",visible:true,accordion:"my-accordion10",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Sale_Returns_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Sale_Returns_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Sale_Returns_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Sale_Returns_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Sale_Returns_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Sale_Returns_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Sale_Returns_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Sale_Returns_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Sale_Returns_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Sale_Returns_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Sale_Returns_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Sale_Returns_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Return-Purchase",modifiers:{"panel-Return-Purchase":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("PurchasesReturn"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Return-Purchase",visible:true,accordion:"my-accordion11",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Purchase_Returns_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Purchase_Returns_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Purchase_Returns_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Purchase_Returns_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Purchase_Returns_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Purchase_Returns_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Purchase_Returns_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Purchase_Returns_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Purchase_Returns_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Purchase_Returns_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Purchase_Returns_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Purchase_Returns_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Payment-Sales",modifiers:{"panel-Payment-Sales":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("PaymentsSales"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Payment-Sales",visible:true,accordion:"my-accordion12",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_sales_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_sales_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_sales_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_sales_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_sales_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_sales_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_sales_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_sales_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_sales_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_sales_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_sales_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_sales_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Payment-Purchases",modifiers:{"panel-Payment-Purchases":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("PaymentsPurchases"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Payment-Purchases",visible:true,accordion:"my-accordion13",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_purchases_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_purchases_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_purchases_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_purchases_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_purchases_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_purchases_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_purchases_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_purchases_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_purchases_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_purchases_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_purchases_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_purchases_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Payment-Returns",modifiers:{"panel-Payment-Returns":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("PaymentsReturns"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Payment-Returns",visible:true,accordion:"my-accordion14",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_returns_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_returns_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_returns_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_returns_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_returns_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_returns_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_returns_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_returns_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_returns_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"payment_returns_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"payment_returns_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="payment_returns_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Customers",modifiers:{"panel-Customers":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("Customers"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Customers",visible:true,accordion:"my-accordion15",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Customers_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Customers_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Customers_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Customers_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Customers_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Customers_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Customers_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Customers_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Customers_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Customers_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Customers_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Customers_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"customers_import"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"customers_import")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="customers_import",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Import_Customers")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Suppliers",modifiers:{"panel-Suppliers":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("Suppliers"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Suppliers",visible:true,accordion:"my-accordion16",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Suppliers_view"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Suppliers_view")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Suppliers_view",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("View")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Suppliers_add"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Suppliers_add")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Suppliers_add",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Add")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Suppliers_edit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Suppliers_edit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Suppliers_edit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Edit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Suppliers_delete"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Suppliers_delete")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Suppliers_delete",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Del")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Suppliers_import"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Suppliers_import")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Suppliers_import",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Import_Suppliers")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Reports",modifiers:{"panel-Reports":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("Reports"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Reports",visible:true,accordion:"my-accordion17",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_payments_Sales"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_payments_Sales")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_payments_Sales",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Reports_payments_Sales")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_payments_Purchases"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_payments_Purchases")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_payments_Purchases",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Reports_payments_Purchases")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_payments_Sale_Returns"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_payments_Sale_Returns")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_payments_Sale_Returns",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Reports_payments_Sale_Return")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_payments_purchase_Return"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_payments_purchase_Return")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_payments_purchase_Return",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Reports_payments_Purchase_Return")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_sales"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_sales")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_sales",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("SalesReport")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_online"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_online")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_online",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v("تقرير الأونلاين")]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_purchase"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_purchase")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_purchase",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("PurchasesReport")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_customers"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_customers")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_customers",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("CustomersReport")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_suppliers"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_suppliers")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_suppliers",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("SuppliersReport")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_profit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_profit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_profit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("ProfitandLoss")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Reports_quantity_alerts"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Reports_quantity_alerts")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Reports_quantity_alerts",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("ProductQuantityAlerts")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Warehouse_report"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Warehouse_report")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Warehouse_report",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("WarehouseStockChart")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"Item_report"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"Item_report")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="Item_report",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Item_report")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Settings",modifiers:{"panel-Settings":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("Settings"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-Settings",visible:true,accordion:"my-accordion18",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"setting_system"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"setting_system")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="setting_system",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("SystemSettings")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"category"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"category")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="category",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Categories")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"brand"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"brand")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="brand",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Brand")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"currency"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"currency")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="currency",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Currencies")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"warehouse"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"warehouse")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="warehouse",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Warehouses")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"unit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"unit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="unit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Units")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"backup"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"backup")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="backup",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("Backup")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"4"}},[_c("b-card",{staticClass:"ul-card__border-radius",attrs:{"no-body":""}},[_c("b-card-header",{staticClass:"p-1",attrs:{"header-tag":"header",role:"tab"}},[_c("b-button",{directives:[{name:"b-toggle",rawName:"v-b-toggle.panel-Settings",modifiers:{"panel-Settings":true}}],staticClass:"card-title mb-0",attrs:{block:"",href:"#",variant:"transparent"}},[_vm._v(_vm._s(_vm.$t("General"))+"\n                                        ")])],1),_vm._v(" "),_c("b-collapse",{attrs:{id:"panel-general",visible:true,accordion:"my-accordion20",role:"tabpanel"}},[_c("b-card-body",[_c("b-card-text",[_c("b-row",[_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_revenue"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_revenue")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_revenue",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_revenue")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_sales"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_sales")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_sales",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_sales")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_purchases"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_purchases")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_purchases",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_purchases")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_return_purchases"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_return_purchases")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_return_purchases",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_return_purchases")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_return_sales"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_return_sales")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_return_sales",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_return_sales")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_profit"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_profit")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_profit",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_profit")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_end_capital"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_end_capital")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_end_capital",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_end_capital")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_takes"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_takes")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_takes",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_takes")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_cash_additions"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_cash_additions")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_cash_additions",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v("كارت إضافة كاش في الصفحة الرئيسية")]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"6"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_expenses"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_expenses")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_expenses",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_expenses")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_today_sales_purchases"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_today_sales_purchases")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_today_sales_purchases",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_today_sales_purchases")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_week_sales_purchases"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_week_sales_purchases")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_week_sales_purchases",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_week_sales_purchases")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_hot_selling_year"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_hot_selling_year")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_hot_selling_year",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_hot_selling_year")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_stock_alert"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_stock_alert")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_stock_alert",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_stock_alert")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_hot_selling_month"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_hot_selling_month")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_hot_selling_month",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_hot_selling_month")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_payment_sender_recipient"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_payment_sender_recipient")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_payment_sender_recipient",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_payment_sender_recipient")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_top_clients_month"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_top_clients_month")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_top_clients_month",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_top_clients_month")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_recent_sales"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_recent_sales")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_recent_sales",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_recent_sales")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_recent_purchases"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_recent_purchases")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_recent_purchases",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_recent_purchases")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_revenue_paid_due"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_revenue_paid_due")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_revenue_paid_due",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_revenue_paid_due")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_daily_payment_status"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_daily_payment_status")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_daily_payment_status",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_daily_payment_status")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])]),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("label",{staticClass:"checkbox checkbox-outline-primary"},[_c("input",{directives:[{name:"model",rawName:"v-model",value:_vm.permissions,expression:"permissions"}],attrs:{type:"checkbox",checked:"",value:"home_card_stock_categories"},domProps:{checked:Array.isArray(_vm.permissions)?_vm._i(_vm.permissions,"home_card_stock_categories")>-1:_vm.permissions},on:{change:function change($event){var $$a=_vm.permissions,$$el=$event.target,$$c=$$el.checked?true:false;if(Array.isArray($$a)){var $$v="home_card_stock_categories",$$i=_vm._i($$a,$$v);if($$el.checked){$$i<0&&(_vm.permissions=$$a.concat([$$v]));}else {$$i>-1&&(_vm.permissions=$$a.slice(0,$$i).concat($$a.slice($$i+1)));}}else {_vm.permissions=$$c;}}}}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.$t("home_card_stock_categories")))]),_vm._v(" "),_c("span",{staticClass:"checkmark"})])])],1)],1)],1)],1)],1)],1)],1),_vm._v(" "),_c("b-col",{attrs:{md:"12"}},[_c("b-button",{attrs:{variant:"primary",type:"submit",disabled:_vm.SubmitProcessing}},[_vm._v("\n                                "+_vm._s(_vm.$t("submit"))+"\n                            ")]),_vm._v(" "),_vm.SubmitProcessing?_vm._m(0):_vm._e()],1)],1)],1)],1)],1)],1):_vm._e()],1);};var staticRenderFns=[function(){var _vm=this,_c=_vm._self._c;return _c("div",{staticClass:"typo__p"},[_c("div",{staticClass:"spinner sm spinner-primary mt-3"})]);}];render._withStripped=true;

/***/}),

/***/"./resources/src/views/app/pages/settings/permissions/Edit_permission.vue":(
/*!********************************************************************************!*\
  !*** ./resources/src/views/app/pages/settings/permissions/Edit_permission.vue ***!
  \********************************************************************************/
/*! exports provided: default */
/***/function _resources_src_views_app_pages_settings_permissions_Edit_permissionVue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _Edit_permission_vue_vue_type_template_id_49bd216a__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! ./Edit_permission.vue?vue&type=template&id=49bd216a */"./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=template&id=49bd216a");
/* harmony import */var _Edit_permission_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__=__webpack_require__(/*! ./Edit_permission.vue?vue&type=script&lang=js */"./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=script&lang=js");
/* empty/unused harmony star reexport *//* harmony import */var _node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__=__webpack_require__(/*! ../../../../../../../node_modules/vue-loader/lib/runtime/componentNormalizer.js */"./node_modules/vue-loader/lib/runtime/componentNormalizer.js");





/* normalize component */

var component=Object(_node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__["default"])(
_Edit_permission_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__["default"],
_Edit_permission_vue_vue_type_template_id_49bd216a__WEBPACK_IMPORTED_MODULE_0__["render"],
_Edit_permission_vue_vue_type_template_id_49bd216a__WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"],
false,
null,
null,
null

);
component.options.__file="resources/src/views/app/pages/settings/permissions/Edit_permission.vue";
/* harmony default export */__webpack_exports__["default"]=component.exports;

/***/}),

/***/"./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=script&lang=js":(
/*!********************************************************************************************************!*\
  !*** ./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=script&lang=js ***!
  \********************************************************************************************************/
/*! exports provided: default */
/***/function _resources_src_views_app_pages_settings_permissions_Edit_permissionVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_Edit_permission_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../../../node_modules/vue-loader/lib??vue-loader-options!./Edit_permission.vue?vue&type=script&lang=js */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=script&lang=js");
/* empty/unused harmony star reexport *//* harmony default export */__webpack_exports__["default"]=_node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_Edit_permission_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__["default"];

/***/}),

/***/"./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=template&id=49bd216a":(
/*!**************************************************************************************************************!*\
  !*** ./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=template&id=49bd216a ***!
  \**************************************************************************************************************/
/*! exports provided: render, staticRenderFns */
/***/function _resources_src_views_app_pages_settings_permissions_Edit_permissionVueVueTypeTemplateId49bd216a(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_Edit_permission_vue_vue_type_template_id_49bd216a__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../../../node_modules/vue-loader/lib/loaders/templateLoader.js??ref--6!../../../../../../../node_modules/vue-loader/lib??vue-loader-options!./Edit_permission.vue?vue&type=template&id=49bd216a */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/settings/permissions/Edit_permission.vue?vue&type=template&id=49bd216a");
/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"render",function(){return _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_Edit_permission_vue_vue_type_template_id_49bd216a__WEBPACK_IMPORTED_MODULE_0__["render"];});

/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_Edit_permission_vue_vue_type_template_id_49bd216a__WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"];});



/***/})

}]);

}());
